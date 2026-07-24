<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * 会員登録・ログイン・ログアウトおよびプロフィール（発行者情報）の
 * 参照・更新を扱うコントローラー。
 *
 * トークン認証（Sanctum）を採用しているため、register/loginでは
 * アクセストークンを発行し、以降のリクエストではBearerトークンで
 * 認証する。
 */
class AuthController extends Controller
{
    /**
     * 新規ユーザーを登録し、アクセストークンを発行する。
     */
    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'company_name' => $request->validated('company_name'),
        ]);

        $token = $user->createToken('invoa-web')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    /**
     * メールアドレスとパスワードでログインし、アクセストークンを発行する。
     *
     * @throws ValidationException 認証情報が一致しない場合
     */
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['メールアドレスまたはパスワードが正しくありません。'],
            ]);
        }

        $token = $user->createToken('invoa-web')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }

    /**
     * 現在リクエストに使われているアクセストークンのみを失効させる。
     * 他端末で発行済みのトークンには影響しない。
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /**
     * ログイン中ユーザー自身の情報を返す。
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * 発行者情報（会社名・住所・振込先など）を更新する。
     * ここで保存した内容が見積書・請求書PDFの発行者欄に反映される。
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $user->update($request->validated());

        return new UserResource($user);
    }
}
