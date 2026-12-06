<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Password};
use Illuminate\Support\Str;
use App\Services\AuditService;
class ProfileController extends Controller {
    public function __construct(private readonly AuditService $audit) {}
    public function edit(Request $request) { return view('profile.edit', ['user' => $request->user()]); }
    public function update(Request $request) {
        $user = $request->user();
        $data = $request->validate(['name'=>['required','string','max:120'],'phone'=>['nullable','string','max:32'],'email'=>['required','email','max:255','unique:users,email,'.$user->id]]);
        $user->update($data); return back()->with('success', 'Profile updated.');
    }
    public function password(Request $request) {
        $data = $request->validate(['current_password'=>['required','string'],'password'=>['required','confirmed','string','min:8']]);
        abort_unless(Hash::check($data['current_password'], $request->user()->password), 422, 'Current password is incorrect.');
        $user = $request->user();
        DB::transaction(function () use ($request, $user, $data) {
            $user->forceFill(['password' => Hash::make($data['password']), 'remember_token' => Str::random(60)])->save();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->where('id', '<>', $request->session()->getId())->delete();
            }
            $this->audit->record($user, 'auth.password_changed', $user);
        });
        $request->session()->regenerate();
        return back()->with('success', 'Password changed.');
    }
}
