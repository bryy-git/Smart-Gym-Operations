<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\Rule;
use RuntimeException;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->paymentFilters($request);
        $routePrefix = $this->routePrefix($request);
        $paymentQuery = $this->filteredPayments($filters);
        $memberPaymentTotal = (float) (clone $paymentQuery)
            ->reorder()
            ->whereNotNull('membership_id')
            ->sum('amount');
        $walkInPaymentTotal = (float) (clone $paymentQuery)
            ->reorder()
            ->whereNotNull('walk_in_id')
            ->sum('amount');
        $totalPaymentTotal = (float) (clone $paymentQuery)->reorder()->sum('amount');
        $planCounts = $routePrefix === 'admin.' ? $this->planCounts($paymentQuery) : null;
        $payments = $paymentQuery
            ->with(['membership.member.user', 'walkIn'])
            ->paginate(15)
            ->appends($request->query());

        return view('payments.index', [
            'routePrefix' => $routePrefix,
            'payments' => $payments,
            'planCounts' => $planCounts,
            'search' => $filters['search'] ?? '',
            'method' => $filters['method'] ?? '',
            'dateFrom' => $filters['date_from'] ?? '',
            'dateTo' => $filters['date_to'] ?? '',
            'memberPaymentTotal' => $memberPaymentTotal,
            'walkInPaymentTotal' => $walkInPaymentTotal,
            'totalPaymentTotal' => $totalPaymentTotal,
        ]);
    }

    private function planCounts(Builder $payments): Collection
    {
        return DB::table('memberships')
            ->join('membership_plans', 'membership_plans.plan_id', '=', 'memberships.plan_id')
            ->whereIn('memberships.membership_id', (clone $payments)->reorder()->select('payments.membership_id'))
            ->select('membership_plans.plan_name')
            ->selectRaw('COUNT(*) AS membership_count')
            ->groupBy('membership_plans.plan_id', 'membership_plans.plan_name')
            ->orderByDesc('membership_count')
            ->orderBy('membership_plans.plan_name')
            ->orderBy('membership_plans.plan_id')
            ->get();
    }

    public function downloadPdf(Request $request): Response|RedirectResponse
    {
        $filters = $this->paymentFilters($request);
        $generatedAt = now(Payment::DISPLAY_TIMEZONE);
        $rows = [];

        foreach ($this->filteredPayments($filters)->with('membership.member')->lazy() as $payment) {
            $member = $payment->membership?->member;
            $receivedAt = $payment->localPaymentDate();
            $rows[] = [
                'member' => $member ? trim($member->first_name.' '.$member->last_name) : trim($payment->walkIn->first_name.' '.$payment->walkIn->last_name).' (Walk-in)',
                'received_date' => $receivedAt->format('M j, Y'),
                'received_time' => $receivedAt->format('g:i A'),
                'plan' => $payment->membership?->plan_name_snapshot ?? 'Walk-in day pass',
                'method' => $payment->payment_method,
                'reference' => $payment->reference_number,
                'amount' => $payment->amount,
            ];
        }

        try {
            $pdf = Process::timeout(60)->env(['PYTHONPATH' => config('payment_reports.packages')])->input(json_encode([
                'generated_date' => $generatedAt->format('M j, Y'),
                'generated_time' => $generatedAt->format('g:i A'),
                'filters' => (object) $filters,
                'rows' => $rows,
            ], JSON_THROW_ON_ERROR))->run([
                config('payment_reports.python'),
                base_path('scripts/payment_report_pdf.py'),
                public_path('images/logo.png'),
            ])->throw()->output();
        } catch (RuntimeException $exception) {
            report($exception);

            return redirect()->route($this->routePrefix($request).'payments.index', $filters)
                ->with('error', 'The payment PDF could not be generated. Please try again.');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="payments-'.$generatedAt->toDateString().'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function paymentFilters(Request $request): array
    {
        return array_filter($request->validate([
            'search' => ['nullable', 'string', 'max:190'],
            'method' => ['nullable', Rule::in(['Cash', 'GCash', 'Card', 'Other'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]), fn ($value): bool => $value !== null && $value !== '');
    }

    private function filteredPayments(array $filters): Builder
    {
        return Payment::query()
            ->when(
                isset($filters['search']),
                function (Builder $query) use ($filters): void {
                    $pattern = '%'.mb_strtolower($filters['search']).'%';
                    $query->where(function (Builder $payments) use ($pattern): void {
                        $payments
                            ->whereRaw('LOWER(reference_number) LIKE ?', [$pattern])
                            ->orWhereHas('membership', function (Builder $memberships) use ($pattern): void {
                                $memberships
                                    ->whereRaw('LOWER(plan_name_snapshot) LIKE ?', [$pattern])
                                    ->orWhereHas('member', function (Builder $members) use ($pattern): void {
                                        $members
                                            ->whereRaw('LOWER(first_name) LIKE ?', [$pattern])
                                            ->orWhereRaw('LOWER(last_name) LIKE ?', [$pattern])
                                            ->orWhereHas('user', function (Builder $users) use ($pattern): void {
                                                $users->whereRaw('LOWER(email) LIKE ?', [$pattern]);
                                            });
                                    });
                            })
                            ->orWhereHas('walkIn', function (Builder $walkIns) use ($pattern): void {
                                $walkIns
                                    ->whereRaw('LOWER(first_name) LIKE ?', [$pattern])
                                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$pattern]);
                            });
                    });
                },
            )
            ->when(
                $filters['method'] ?? null,
                fn (Builder $query, string $method): Builder => $query->where('payment_method', $method),
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $from): Builder => $query->where(
                    'payment_date', '>=', Carbon::parse($from, Payment::DISPLAY_TIMEZONE)->startOfDay()->utc(),
                ),
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $to): Builder => $query->where(
                    'payment_date', '<', Carbon::parse($to, Payment::DISPLAY_TIMEZONE)->addDay()->startOfDay()->utc(),
                ),
            )
            ->orderByDesc('payment_date')
            ->orderByDesc('payment_id');
    }

    public function show(Request $request, Payment $payment): View
    {
        $payment->load([
            'membership.member.user',
            'membership.plan',
            'walkIn',
            'receiver',
        ]);

        return view('payments.show', [
            'routePrefix' => $this->routePrefix($request),
            'payment' => $payment,
        ]);
    }

    public function receipt(Request $request, Payment $payment): View
    {
        $payment->load(['membership.member.user', 'walkIn', 'receiver']);

        return view('payments.receipt', [
            'payment' => $payment,
            'audience' => ucfirst($this->routePrefix($request) === 'staff.' ? 'staff' : 'admin'),
        ]);
    }

    public function memberIndex(Request $request): View
    {
        $member = $this->memberForUser($request);
        $payments = Payment::query()
            ->with(['membership'])
            ->whereHas('membership', fn (Builder $query): Builder => $query->where('member_id', $member->member_id))
            ->orderByDesc('payment_date')
            ->orderByDesc('payment_id')
            ->paginate(15);

        return view('payments.member-index', [
            'payments' => $payments,
        ]);
    }

    public function memberShow(
        Request $request,
        Payment $payment,
    ): View {
        $member = $this->memberForUser($request);
        $payment = Payment::query()
            ->whereKey($payment->payment_id)
            ->whereHas('membership', fn (Builder $query): Builder => $query->where('member_id', $member->member_id))
            ->with('membership')
            ->firstOrFail();

        return view('payments.member-show', [
            'payment' => $payment,
        ]);
    }

    public function memberReceipt(Request $request, Payment $payment): View
    {
        $member = $this->memberForUser($request);
        $payment = Payment::query()
            ->whereKey($payment->payment_id)
            ->whereHas('membership', fn (Builder $query): Builder => $query->where('member_id', $member->member_id))
            ->with(['membership.member.user', 'receiver'])
            ->firstOrFail();

        return view('payments.receipt', [
            'payment' => $payment,
            'audience' => 'Member',
        ]);
    }

    private function memberForUser(Request $request): Member
    {
        return Member::query()
            ->where('user_id', $request->user()->user_id)
            ->firstOrFail();
    }

    private function routePrefix(Request $request): string
    {
        return str_starts_with((string) $request->route()->getName(), 'staff.')
            ? 'staff.'
            : 'admin.';
    }
}
