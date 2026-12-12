<?php

namespace App\Modules\Quotes\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Customers\Actions\FindOrCreateCustomer;
use App\Modules\Customers\Models\Customer;
use App\Modules\Money\Exceptions\InvalidAmount;
use App\Modules\Money\Money;
use App\Modules\Quotes\Enums\QuoteStatus;
use App\Modules\Quotes\Models\Quote;
use App\Modules\Quotes\Models\QuoteRevision;
use App\Modules\Tenancy\Actions\NextNumber;
use App\Modules\Tenancy\TenantContext;
use App\Modules\Tenancy\Transaction;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Opens a draft quote with its first revision R0 (spec 0002 R-1…R-5). The rules are checked here
 * as well as in the form (docs/security.md): this is the one way to create a quote.
 */
final class CreateDraftQuote
{
    public const TIMEZONE = 'Europe/Istanbul';

    public const EARLIEST_DATE = '2000-01-01';

    public function __construct(
        private readonly Gate $gate,
        private readonly TenantContext $tenant,
        private readonly Transaction $transaction,
        private readonly FindOrCreateCustomer $customers,
        private readonly NextNumber $numbers,
    ) {}

    /** The organization's local "today" (plan 0002, R6). */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * @return array<string, list<string|Closure>>
     */
    public static function rules(): array
    {
        return [
            'customerName' => ['required', 'string', 'max:'.Customer::NAME_MAX],
            'title' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'string', self::amountRule()],
            'scopeNote' => ['nullable', 'string', 'max:2000'],
            'quotedOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.self::EARLIEST_DATE, 'before_or_equal:'.self::today()->toDateString()],
        ];
    }

    /**
     * @param  array{customerName?: mixed, title?: mixed, amount?: mixed, scopeNote?: mixed, quotedOn?: mixed}  $input
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, array $input): Quote
    {
        $this->gate->forUser($actor)->authorize('create', Quote::class);

        if ($actor->organization_id !== $this->tenant->id()) {
            throw new AuthorizationException;
        }

        /** @var array{customerName: string, title: string, amount: string, scopeNote: string|null, quotedOn: string} $valid */
        $valid = Validator::make(self::normalized($input), self::rules())->validate();
        $amount = Money::parse($valid['amount']);
        $quotedOn = CarbonImmutable::createFromFormat('Y-m-d', $valid['quotedOn'], self::TIMEZONE);

        if ($quotedOn === null) {
            throw ValidationException::withMessages(['quotedOn' => __('validation.date_format', ['attribute' => __('validation.attributes.quotedOn'), 'format' => 'YYYY-AA-GG'])]);
        }

        $note = trim((string) $valid['scopeNote']);

        return $this->transaction->run(function () use ($valid, $amount, $quotedOn, $note): Quote {
            $customer = $this->customers->handle($valid['customerName']);
            $year = (int) $quotedOn->format('Y');
            $sequence = $this->numbers->take('quote:'.$year);

            $quote = new Quote(['title' => trim($valid['title'])]);
            $quote->forceFill([
                'customer_id' => $customer->id,
                'number' => Quote::numberFor($year, $sequence),
                'year' => $year,
                'sequence' => $sequence,
                'status' => QuoteStatus::Draft,
                'quoted_on' => $quotedOn->toDateString(),
            ])->save();

            $revision = new QuoteRevision(['scope_note' => $note === '' ? null : $note]);
            $revision->forceFill(['quote_id' => $quote->id, 'revision' => 0, 'amount' => $amount->kurus()])->save();

            return $quote;
        });
    }

    /**
     * Spaces around the names are ignored (R-2, R-3), so lengths are checked without them
     * (review round 1, L-4).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalized(array $input): array
    {
        foreach (['customerName', 'title', 'scopeNote'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = trim($input[$field]);
            }
        }

        return $input;
    }

    /**
     * The amount as Money (spec 0002 R-4), in the same validation pass as the other fields so the
     * form shows every error at once; the message names the rule that was broken.
     */
    private static function amountRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            try {
                Money::parse((string) $value);
            } catch (InvalidAmount $e) {
                $fail(__('quotes.amount.'.$e->reason));
            }
        };
    }
}
