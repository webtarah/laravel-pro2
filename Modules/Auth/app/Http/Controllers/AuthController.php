<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\User\Models\User;

class AuthController extends Controller
{
    public function checkUser(Request $request)
    {
        $cotanct = $request->input('contact');

        $user = User::where('email', $cotanct)
            ->orWhere('phone', $cotanct)
            ->exists();

        if($user) {
           // return $this->successResponse(__('auth::auth.user_exists'));
            return response()->json('user exist');
        }

        //return $this->errorResponse(__('auth::auth.user_not_found'), code: 404);
        return response()->json('user not found',404);
    }
}
