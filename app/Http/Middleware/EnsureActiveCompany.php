<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCompany
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $activeCompanyId = $request->session()->get('active_company_id');
        $company = Company::query()
            ->whereKey($activeCompanyId)
            ->where('status', 'active')
            ->whereHas('users', fn ($query) => $query->where('users.id', $user->getKey()))
            ->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->getKey())->where('status', 'active'))
            ->first();

        if ($company === null && $activeCompanyId !== null && Company::query()->whereKey($activeCompanyId)->exists()) {
            abort(404);
        }

        if ($company === null) {
            $company = Company::query()
                ->where('status', 'active')
                ->whereHas('users', fn ($query) => $query->where('users.id', $user->getKey()))
                ->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->getKey())->where('status', 'active'))
                ->orderBy('legal_name')
                ->first();
        }

        if ($company === null) {
            $request->session()->forget(['active_company_id', 'active_firm_id']);

            return redirect()->route('dashboard')->with('status', 'Primero crea o solicita acceso a una empresa.');
        }

        $request->session()->put(['active_company_id' => $company->getKey(), 'active_firm_id' => $company->accounting_firm_id]);

        return $next($request);
    }
}
