<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    public function create(Request $request)
    {
        $payload = $this->authenticate($request);
        if ($payload instanceof \Illuminate\Http\JsonResponse) {
            return $payload;
        }

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $report = Report::create([
            'user_id' => $payload['sub'],
            'title' => $request->title,
            'description' => $request->description,
            'location' => $request->location,
            'category' => $request->category,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Laporan berhasil dibuat.',
            'report' => $report,
        ], 201);
    }

    public function get(Request $request)
    {
        $payload = $this->authenticate($request);
        if ($payload instanceof \Illuminate\Http\JsonResponse) {
            return $payload;
        }

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:reports,id'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $report = Report::find($request->id);
        if (! $report) {
            return response()->json(['message' => 'Laporan tidak ditemukan.'], 404);
        }

        if ($payload['role'] !== 'government' && $report->user_id !== $payload['sub']) {
            return response()->json(['message' => 'Akses tidak sah ke laporan ini.'], 403);
        }

        return response()->json(['report' => $report]);
    }

    public function update(Request $request)
    {
        $payload = $this->authenticate($request);
        if ($payload instanceof \Illuminate\Http\JsonResponse) {
            return $payload;
        }

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:reports,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:pending,reviewed,resolved,rejected'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $report = Report::find($request->id);

        if (! $report) {
            return response()->json(['message' => 'Laporan tidak ditemukan.'], 404);
        }

        if ($payload['role'] !== 'government' && $report->user_id !== $payload['sub']) {
            return response()->json(['message' => 'Upaya pembaruan tidak sah.'], 403);
        }

        if ($payload['role'] !== 'government' && $request->filled('status')) {
            return response()->json(['message' => 'Hanya pemerintah yang dapat memperbarui status laporan.'], 403);
        }

        $report->fill(array_filter([
            'title' => $request->title,
            'description' => $request->description,
            'location' => $request->location,
            'category' => $request->category,
            'status' => $request->status,
        ], fn ($value) => ! is_null($value)));
        $report->save();

        return response()->json([
            'message' => 'Laporan berhasil diperbarui.',
            'report' => $report,
        ]);
    }

    public function getAll(Request $request)
    {
        $payload = $this->authenticate($request);
        if ($payload instanceof \Illuminate\Http\JsonResponse) {
            return $payload;
        }

        $reports = $payload['role'] === 'government'
            ? Report::orderBy('created_at', 'desc')->get()
            : Report::where('user_id', $payload['sub'])->orderBy('created_at', 'desc')->get();

        return response()->json(['reports' => $reports]);
    }

    private function authenticate(Request $request)
    {
        $authorization = $request->header('Authorization');

        if (! is_string($authorization) || ! str_starts_with($authorization, 'Bearer ')) {
            return response()->json(['message' => 'Token otorisasi tidak ditemukan.'], 401);
        }

        try {
            return $this->validateToken(trim(substr($authorization, 7)));
        } catch (\Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }
    }

    private function validateToken(string $token): array
    {
        $payload = $this->decodeJwt($token);

        if (! isset($payload['exp']) || time() >= $payload['exp']) {
            throw new \RuntimeException('Token kedaluwarsa.');
        }

        if (! isset($payload['jti'])) {
            throw new \RuntimeException('Token tidak valid.');
        }

        if (Cache::has($this->blacklistKey($payload['jti']))) {
            throw new \RuntimeException('Token telah dicabut.');
        }

        return $payload;
    }

    private function decodeJwt(string $token): array
    {
        $segments = explode('.', $token);

        if (count($segments) !== 3) {
            throw new \RuntimeException('Format token tidak valid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $segments;

        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);
        $signature = $this->base64UrlDecode($encodedSignature);

        if (! is_array($payload) || ! is_string($signature)) {
            throw new \RuntimeException('Payload token tidak valid.');
        }

        $expected = hash_hmac('sha256', "$encodedHeader.$encodedPayload", $this->jwtSecret(), true);

        if (! hash_equals($expected, $signature)) {
            throw new \RuntimeException('Signature token tidak valid.');
        }

        return $payload;
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;

        if ($remainder) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($value, '-_', '+/'));
    }

    private function jwtSecret(): string
    {
        $secret = env('JWT_SECRET', config('app.key'));

        if (str_starts_with($secret, 'base64:')) {
            $secret = base64_decode(substr($secret, 7));
        }

        return $secret;
    }

    private function blacklistKey(string $jti): string
    {
        return "jwt_blacklist:{$jti}";
    }
}
