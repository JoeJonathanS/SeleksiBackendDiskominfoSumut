<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthenticationController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['nullable', 'in:government,user'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role ?? 'user',
        ]);

        $token = $this->issueToken($user);

        return response()->json([
            'message' => 'Berhasil mendaftar.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah. Periksa kembali isian Anda.'], 401);
        }

        $token = $this->issueToken($user);

        return response()->json([
            'message' => 'Login Berhasil.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $authorization = $request->header('Authorization');

        if (! is_string($authorization) || ! str_starts_with($authorization, 'Bearer ')) {
            return response()->json(['message' => 'Token otorisasi tidak ditemukan.'], 401);
        }

        $token = trim(substr($authorization, 7));

        try {
            $payload = $this->validateToken($token);
        } catch (\Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }

        Cache::put($this->blacklistKey($payload['jti']), true, $payload['exp'] - time());

        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function issueToken(User $user): array
    {
        $issuedAt = time();
        $expiresIn = 60 * 60 * 6; // 6 hours
        $expiresAt = $issuedAt + $expiresIn;
        $jti = bin2hex(random_bytes(16));

        $payload = [
            'iss' => url('/'),
            'sub' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'jti' => $jti,
        ];

        return [
            'access_token' => $this->encodeJwt($payload),
            'token_type' => 'Bearer',
            'expires_in' => $expiresIn,
            'expires_at' => date('c', $expiresAt),
        ];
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

    private function encodeJwt(array $payload): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];

        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES)),
            $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES)),
        ];

        $signature = hash_hmac('sha256', implode('.', $segments), $this->jwtSecret(), true);
        $segments[] = $this->base64UrlEncode($signature);

        return implode('.', $segments);
    }

    private function decodeJwt(string $token): array
    {
        $segments = explode('.', $token);

        if (count($segments) !== 3) {
            throw new \RuntimeException('Format token tidak valid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $segments;

        $header = json_decode($this->base64UrlDecode($encodedHeader), true);
        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);
        $signature = $this->base64UrlDecode($encodedSignature);

        if (! is_array($payload) || ! is_array($header) || ! is_string($signature)) {
            throw new \RuntimeException('Payload token tidak valid.');
        }

        $expected = hash_hmac('sha256', "$encodedHeader.$encodedPayload", $this->jwtSecret(), true);

        if (! hash_equals($expected, $signature)) {
            throw new \RuntimeException('Signature token tidak valid.');
        }

        return $payload;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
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
