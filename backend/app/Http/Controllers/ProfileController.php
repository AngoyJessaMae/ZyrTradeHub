<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Password};
class ProfileController extends Controller {
    public function edit(Request $request) { return view('profile.edit', ['user' => $request->user()]); }
    public function update(Request $request) {
        $user = $request->user();
        $data = $request->validate(['name'=>['required','string','max:120'],'phone'=>['nullable','string','max:32'],'email'=>['required','email','max:255','unique:users,email,'.$user->id]]);
        $user->update($data); return back()->with('success', 'Profile updated.');
    }
    public function password(Request $request) {
        $data = $request->validate(['current_password'=>['required'],'password'=>['required','confirmed','min:8']]);
        abort_unless(Hash::check($data['current_password'], $request->user()->password), 422, 'Current password is incorrect.');
        $request->user()->update(['password'=>Hash::make($data['password'])]);
        return back()->with('success', 'Password changed.');
    }
}
