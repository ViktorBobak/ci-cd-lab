<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureManagerAccess
{
    /**
     * Захищає операції створення товарів у довіднику супермаркету (UC-30).

     * Запит на модифікацію даних (POST) допускається лише за наявності
     * чинного заголовка X-Manager-Token, який підтверджує роботу з
     * уповноваженого термінала менеджера. На зворотному шляху конвеєра
     * відповідь збагачується службовим заголовком X-Security-Policy.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post')) {
            $providedToken = (string) $request->header('X-Manager-Token', '');
            $expectedToken = (string) config('products.manager_token', '');

            if (
                $expectedToken === ''
                || $providedToken === ''
                || ! hash_equals($expectedToken, $providedToken)
            ) {
                return response()->json([
                    'status' => 'access_denied',
                    'message' => 'Відхилено: операція створення товару потребує чинного заголовка X-Manager-Token.',
                ], 403);
            }
        }

        $response = $next($request);
        $response->headers->set('X-Security-Policy', 'Enforced');

        return $response;
    }
}
