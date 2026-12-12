<?php

namespace App\Modules\Quotes\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Audit\Actions\RecordEvent;
use App\Modules\Money\Money;
use App\Modules\Quotes\Enums\QuoteStatus;
use App\Modules\Quotes\Exceptions\QuoteChanged;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use App\Modules\Quotes\Rules\Amount;
use App\Modules\Tenancy\TenantContext;
use App\Modules\Tenancy\Transaction;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Adds the next revision to a draft quote (spec 0003 R-3…R-6, R-9; BR-4). The rules are checked here
 * as well as in the form (docs/security.md): this is the one way to add a revision.
 */
final class AddRevision
{
    public function __construct(
        private readonly Gate $gate,
        private readonly TenantContext $tenant,
        private readonly Transaction $transaction,
        private readonly RecordEvent $events,
    ) {}

    /**
     * @return array<string, list<string|Closure>>
     */
    public static function rules(): array
    {
        return [
            'amount' => ['required', 'string', Amount::rule()],
            'scopeNote' => ['nullable', 'string', 'max:2000'],
            'revisedOn' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CreateDraftQuote::today()->toDateString()],
        ];
    }

    /**
     * @param  int  $expectedRevision  the revision the user saw when they opened the form
     * @param  array{amount?: mixed, scopeNote?: mixed, revisedOn?: mixed}  $input
     *
     * @throws AuthorizationException
     * @throws ValidationException
     * @throws QuoteChanged
     */
    public function handle(User $actor, Quote $quote, int $expectedRevision, array $input): QuoteRevision
    {
        $this->gate->forUser($actor)->authorize('addRevision', $quote);

        if ($actor->organization_id !== $this->tenant->id()) {
            throw new AuthorizationException;
        }

        if (is_string($input['scopeNote'] ?? null)) {
            $input['scopeNote'] = trim($input['scopeNote']);
        }

        /** @var array{amount: string, scopeNote: string|null, revisedOn: string} $valid */
        $valid = Validator::make($input, self::rules())->validate();
        $amount = Money::parse($valid['amount']);
        $note = ($valid['scopeNote'] ?? '') === '' ? null : $valid['scopeNote'];

        return $this->transaction->run(function () use ($actor, $quote, $expectedRevision, $valid, $amount, $note): QuoteRevision {
            // The quote row is locked until the end: a second request waits here and then sees this
            // revision as the latest, so it never takes the same number (R-9).
            $locked = Quote::query()->whereKey($quote->id)->lockForUpdate()->firstOrFail();
            $latest = $locked->revisions()->orderByDesc('revision')->firstOrFail();

            // Draft is the only status until spec 0004 adds the others; the check guards that change.
            // @phpstan-ignore notIdentical.alwaysFalse
            if ($locked->status !== QuoteStatus::Draft || $latest->revision !== $expectedRevision) {
                throw new QuoteChanged;
            }

            if ($valid['revisedOn'] < $latest->revised_on->toDateString()) {
                throw ValidationException::withMessages([
                    'revisedOn' => __('quotes.revision.before_previous', ['date' => $latest->revised_on->format('d.m.Y')]),
                ]);
            }

            if ($amount->kurus() === $latest->amount && $note === $latest->scope_note) {
                throw ValidationException::withMessages(['amount' => __('quotes.revision.same')]);
            }

            $revision = new QuoteRevision(['scope_note' => $note]);
            $revision->forceFill([
                'quote_id' => $locked->id,
                'revision' => $latest->revision + 1,
                'amount' => $amount->kurus(),
                'revised_on' => $valid['revisedOn'],
            ])->save();

            $this->events->handle($actor, $locked, Quote::EVENT_REVISION_ADDED, [
                'revision' => $revision->revision,
                'amount' => $revision->amount,
            ]);

            return $revision;
        });
    }
}
