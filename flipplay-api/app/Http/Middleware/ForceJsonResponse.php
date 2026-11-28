<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Memaksa semua request API dianggap meminta JSON, sehingga validasi gagal
// selalu mengembalikan 422 (bukan redirect) walau header Accept lupa diisi di Postman.
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
