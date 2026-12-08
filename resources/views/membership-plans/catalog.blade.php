@extends('layouts.account')

@section('title', 'Membership Plans')

@section('content')
<style>
.member-area .membership-catalog{display:grid;gap:1.25rem}
.member-area .membership-catalog-heading h1{margin:0 0 .35rem;color:#f5f5f7!important;font-size:clamp(2rem,3.2vw,2.8rem);letter-spacing:-.055em}
.member-area .membership-catalog-heading p{margin:0;max-width:58rem;color:#c7c7ce!important}
.member-area .membership-catalog a{color:#f5f5f7!important;text-underline-offset:.2em}
.member-area .membership-catalog a:hover{color:#fff!important}
.member-area .membership-catalog-notice{display:flex;align-items:center;gap:.85rem;margin:0;padding:1rem 1.1rem;border:1px solid rgb(245 245 247 / 16%);border-radius:.9rem;background:#1e1e24;color:#e4e4e7}
.member-area .membership-catalog-notice p{margin:0;line-height:1.55;color:#e4e4e7!important}
.member-area .membership-catalog-notice-icon{display:grid;width:1.8rem;height:1.8rem;flex:0 0 auto;place-items:center;border:1px solid rgb(245 245 247 / 24%);border-radius:50%;color:#f5f5f7;font-size:.9rem;font-weight:700}
.member-area .membership-catalog-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),360px));gap:1rem}
.member-area .membership-plan-card{display:flex;flex-direction:column;gap:.9rem;min-width:0;padding:1.25rem;border:1px solid rgb(245 245 247 / 16%);border-radius:1rem;background:linear-gradient(145deg,#24242b,#1b1b20);color:#f5f5f7;box-shadow:0 14px 35px rgb(0 0 0 / 22%)}
.member-area .membership-plan-card-heading{display:flex;align-items:center;justify-content:space-between;gap:.75rem}
.member-area .membership-plan-card h2{margin:0;color:#f5f5f7!important;font-size:1.15rem}
.member-area .membership-plan-tag{border:1px solid rgb(245 245 247 / 22%);border-radius:999px;padding:.22rem .55rem;color:#e4e4e7;font-size:.72rem;font-weight:650}
.member-area .membership-plan-description{margin:0;color:#c7c7ce!important}
.member-area .membership-plan-price{display:flex;flex-direction:column;gap:.2rem;padding-top:.8rem;border-top:1px solid rgb(245 245 247 / 12%)}
.member-area .membership-plan-price strong{color:#fff!important;font-size:1.65rem;letter-spacing:-.03em;font-variant-numeric:tabular-nums}
.member-area .membership-plan-price span{color:#b6b7bc!important;font-size:.88rem}
.member-area .membership-plan-card .field{margin:0}
.member-area .membership-plan-card label{color:#e4e4e7}
.member-area .membership-plan-card textarea{color-scheme:dark;border-color:rgb(245 245 247 / 22%);background:#15151a;color:#f5f5f7}
.member-area .membership-plan-card button{width:100%;border-color:#f5f5f7;background:#f5f5f7;color:#17171a}
.member-area .membership-plan-card button:hover{border-color:#d7d7de;background:#d7d7de;color:#17171a}
.member-area .membership-catalog-empty{padding:1.2rem;border:1px solid rgb(245 245 247 / 16%);border-radius:.9rem;background:#1e1e24;color:#e4e4e7}
.member-area .membership-catalog-empty p{margin:0;color:#e4e4e7}
.member-area .membership-catalog-footer a{color:#d7d7da!important;text-decoration:none}
.member-area .membership-catalog-footer a:hover{color:#fff!important;text-decoration:underline}
@media(max-width:620px){.member-area .membership-catalog-grid{grid-template-columns:1fr}}
</style>
<div class="membership-catalog">
    <header class="membership-catalog-heading">
        <h1>Membership Plans</h1>
        <p>Choose a plan that fits your training. Membership begins after staff confirms your payment.</p>
    </header>

    @if ($hasCurrentOrUpcomingMembership)
        <section class="membership-catalog-notice" role="status">
            <span class="membership-catalog-notice-icon" aria-hidden="true">i</span>
            <p>You already have an active or upcoming membership. Submit a renewal request from your <a href="{{ route('member.memberships.index') }}">membership history</a>.</p>
        </section>
    @endif

    @if ($plans->isEmpty())
        <section class="membership-catalog-empty"><p>No active membership plans are available right now.</p></section>
    @else
        <div class="membership-catalog-grid">
            @foreach ($plans as $plan)
                <section class="membership-plan-card">
                    <div class="membership-plan-card-heading"><h2>{{ $plan->plan_name }}</h2><span class="membership-plan-tag">Active</span></div>
                    <p class="membership-plan-description">{{ $plan->description ?: 'Gym access for your training routine.' }}</p>
                    <div class="membership-plan-price"><strong>{{ number_format((float) $plan->price, 2) }}</strong><span>for {{ $plan->duration_days }} days</span></div>
                    @unless ($hasCurrentOrUpcomingMembership)
                        <form method="POST" action="{{ route('member.plans.purchase', $plan) }}">
                            @csrf
                            <div class="field">
                                <label for="request_reason_{{ $plan->plan_id }}">Note (optional)</label>
                                <textarea id="request_reason_{{ $plan->plan_id }}" name="request_reason" rows="2" maxlength="2000">{{ old('request_reason') }}</textarea>
                            </div>
                            <button type="submit">Request Purchase</button>
                        </form>
                    @endunless
                </section>
            @endforeach
        </div>
        <div class="pagination">{{ $plans->links() }}</div>
    @endif

    <footer class="membership-catalog-footer"><a href="{{ route('member.memberships.index') }}">View membership and request history</a></footer>
</div>
@endsection


