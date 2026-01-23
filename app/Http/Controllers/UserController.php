<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\EmailOtp;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Hash;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Mail;

class UserController extends Controller
{
    //
    function register(Request $request){

        //1. validating user input

        /*
        Example of a valid input JSON:

        {
            "name":'Tajim',
            "email":'com.tajimz@gmail.com',
            "password":'password@123'
        }

        */
        $validated = $request->validate([
            'name'=> 'required|string|max:255|min:2',
            'email'=>'required|string|email|max:255|unique:users,email',
            'password'=>'required|string|min:8|max:255'

        ]);

        //2. creating user
        $user = User::create(
            [
                'name'=>$validated['name'],
                'email'=>$validated['email'],
                'password'=>Hash::make($validated['password'])
            ]
            
        );

        /*For Email Verification: 
        //3. Sending an email to user 
        $user->sendEmailVerificationNotification();*/
        

        /*For Otp Verification */

        $otp = rand(100000, 999999);

        EmailOtp::create([
            'user_id'=>$user->id,
            'otp'=>Hash::make($otp),
            'expires_at'=>now()->addMinutes(10)
        ]);
        Mail::to($user->email)->send(new OtpMail($otp));

        /*Otp Verificaion End.*/

        /*
        NOTE:
        YOU MUST DEFINE THE NECESSARY ROUTES FOR EMAIL OR OTP VERIFICATION
         */





        //4. email sent, returning json
        return response()->json([
            'status'=>'success',
            'message'=>'User registered. Please verify your email address.'
        ], 201);
    }


    
        public function verifyEmail($id, $hash)
        {
            $user = User::findOrFail($id);
            if (!hash_equals(sha1($user->getEmailForVerification()), $hash)){
                abort(403, 'Invalid verification link.');
            }

            if ($user->hasVerifiedEmail()) {
                return response('Email already verified.');
            }
            $user->markEmailAsVerified();

            return response('Email verified. You may close this window.');

            


        }


    function login(Request $request){
        
        //1. validating user input
        $validated = $request->validate([
            'email'=>'required|email',
            'password'=>'required|string'
        ]);

        //2. checking user credentials
        $user = User::where('email', $validated['email'])->first();

        

        if (!$user || !Hash::check($validated['password'], $user->password)){
            // Invalid credentials
            return response()->json([
                'status'=>'error',
                'message'=>'Invalid credentials.'
            ], 401);

        }

        if (!$user->hasVerifiedEmail()){
            // Email not verified
            return response()->json([
                'status'=>'error',
                'message'=>'Email not verified. Please verify your email address.'
            ], 401);

        }

        //3. credentials are correct, generating sanctum token
        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json([
            'status'=>'success',
            'message'=>'Login successful.',
            'access_token'=>$token,
            'token_type'=>'Bearer'
        ], 200);



    }

    function logout(Request $request){
        //revoking the token that was used to authenticate the current request
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'status'=>'success',
            'message'=>'Logged out successfully.'
        ], 200);
    }


    function resendVerificationMail(Request $request){

        $validated = $request->validate(['email'=>'required|email']);
        $user = User::where('email', $validated['email'])->first();
        
        if (!$user || $user->hasVerifiedEmail()){
            return response()->json([
            'status'=>'info',
            'message'=>'Email is already verified.'
        ], 200);
        }

        

        $user->sendEmailVerificationNotification();
            return response()->json([
                'status'=>'success',
                'message'=>'Verification email resent.'
            ], 200);
    }

    function logoutAllDevices(Request $request){
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()->id;


        //revoking all tokens of the authenticated user except the current one
        $user->tokens()->where('id', '!=', $currentTokenId)->delete();

        
        return response()->json([
            'status'=>'success',
            'message'=>'Logged out from all devices successfully.'
        ], 200);
    }

    function verifyOtp(Request $request){
        $validated = $request->validate([
            'email'=>'required|email',
            'otp'=>'required|min:6|max:6']
        );
        $user = User::where('email', $validated['email'])->first();
        $emailOtp = EmailOtp::where('user_id', $user->id)->latest()->first();

        if (!$emailOtp || $emailOtp->expires_at < now()){
            return response()->json([
                'status'=>'error',
                'message'=>'OTP has expired.'
            ], 400);
        }

        if (!Hash::check($validated['otp'], $emailOtp->otp)){
            return response()->json([
                'status'=>'error',
                'message'=>'Invalid OTP.'
            ], 400);
        }else {
            $user->markEmailAsVerified();
            EmailOtp::where('user_id', $user->id)->delete();
            $token = $user->createToken('auth_token')->plainTextToken;
            return response()->json([
                'status'=>'success',
                'message'=>'Email verified successfully.',
                'access_token'=>$token,
                'token_type'=>'Bearer'
            ], 200);
        }

        

        



    }

    function changePassword(Request $request){
       $validated = $request->validate([
        'password'=>'required|string|min:8|max:255',
        'new_password'=>'required|string|min:8|max:255'
       ]);

       $user = $request->user();
       if (Hash::check($validated['password'], $user->password)){
        $user->password = Hash::make($validated['new_password']);
        $user->save();

        return response()->json([
            'status'=>'success',
            'message'=>'Password changed successfully.'
        ], 200);
       }else {
        return response()->json([
            'status'=>'error',
            'message'=>'Current password is incorrect.'
        ], 400);
       }
    }

    function requestPasswordResetOtp(Request $request){
        $validated = $request->validate([
            'email'=>'required|email'
        ]);
        $user = User::where('email', $validated['email'])->first();
        $otp = rand(100000, 999999);
        PasswordResetOtp::create([
            'user_id'=>$user->id,
            'otp'=>Hash::make($otp),
            'expires_at'=>now()->addMinutes(10)
        ]);

        Mail::to($user->email)->send(new OtpMail($otp));

        return response()->json([
            'status'=>'success',
            'message'=>'Password reset OTP sent to your email.'
        ], 200);


    }

    function resetPasswordWithOtp(Request $request){
        $validated = $request->validate([
            'email'=>'required|email',
            'otp'=>'required|min:6|max:6',
            'new_password'=>'required|string|min:8|max:255'
            ]
        );
        $user = User::where('email', $validated['email'])->first();

        $passwordResetOtp = PasswordResetOtp::where('user_id', $user->id)->latest()->first();
        if (Hash::check($validated['otp'], $passwordResetOtp->otp) && $passwordResetOtp->expires_at > now()){
            $user->password = Hash::make($validated['new_password']);
            $user->save();
            PasswordResetOtp::where('user_id', $user->id)->delete();

            return response()->json([
                'status'=>'success',
                'message'=>'Password reset successfully.'
            ], 200);
    }
        else {
            return response()->json([
                'status'=>'error',
                'message'=>'Invalid or expired OTP.'
            ], 400);
        }
    }




}
