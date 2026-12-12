# Backlog — deferred findings

Findings triaged as **defer**: real, but fixed later by decision (`workflows/feature-development.md`,
step 7) — a human's, or `auto` by the Approvals rule (a Low/Info finding still reported after
fix-2 lands here with `Deferred by: auto`). Nothing lands here without that decision; noise is rejected in the triage record, not parked here.

- A criterion moved out at the ship gate (R-08, `→ moved to B-<n>`) lands here too, by the
  human's ship decision; the entry names the spec and criterion.
- One entry per finding, newest last. Delete the entry in the commit of the work that closes it.
- An entry that grows into new behavior becomes a spec (`specs/active/`), not a fix.

<!-- Format (labels stay English):
- **B-<n>** — <finding, one line> — Source: spec <NNNN>, review round <n> (<file:line>) — Severity: <…>
  — Recommendation: <the reviewer's action> — Deferred by: <name, or auto>, <YYYY-MM-DD>, <why>
  A decision deferred at bootstrap (its REPORT) uses Source: bootstrap <YYYY-MM-DD>.
-->

- **B-1** — Laravel 12 → 13 yükseltmesi (Laravel 12 güvenlik desteği ~Şubat 2027'de biter) — Source: bootstrap 2026-12-12 — Severity: Medium
  — Recommendation: ilk sürüm pilottan önce `/change` ile yükseltme; tarih sınırından önce planla — Deferred by: human, 2026-12-12, stack kararı Laravel 12
- **B-2** — Tahakkuk (hak ediş) esası parametresi (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: pilot talebi gelirse spec; v1 sadece nakit esası (BR-10) — Deferred by: human, 2026-12-12, hesap riskini v1'de düşük tut
- **B-3** — Ay kapanışı kilidi (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: pilot geri bildirimiyle karar; v1 serbest + EventLog (BR-18) — Deferred by: human, 2026-12-12, pilot belirleyecek
- **B-4** — Ek hedef metrikleri: yeni iş sayısı, marj, tahsilat oranı (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: v2 spec'i; model metrik alanı taşıyor (BR-20) — Deferred by: human, 2026-12-12, v1 tek metrik
- **B-5** — Fiyatlama modeli: kurum başı mı, kullanıcı başı mı (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: satış kararı; v1'de faturalama kodu yok — Deferred by: human, 2026-12-12, ürün davranışını etkilemiyor
- **B-6** — KDV dahil/hariç gösterim parametresi (PDF §9) — Source: bootstrap 2026-12-12 — Severity: Info
  — Recommendation: pilot talebiyle spec; v1 her zaman KDV hariç (BR-16) — Deferred by: human, 2026-12-12, tek gösterim karışıklığı önler
