<?php

namespace Tests\Feature;

use App\Enums\VendorStatus;
use App\Models\{Category, CustomerProfile, Inventory, Product, Role, Unit, User, VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth, Hash};
use Tests\TestCase;

class PhaseThreeAuthenticationAuthorizationTest extends TestCase
{
    use RefreshDatabase;
    private function roles(): void { Role::insert([
        ['name'=>'Administrator','slug'=>'administrator','created_at'=>now(),'updated_at'=>now()],
        ['name'=>'Vendor','slug'=>'vendor','created_at'=>now(),'updated_at'=>now()],
        ['name'=>'Customer','slug'=>'customer','created_at'=>now(),'updated_at'=>now()],
    ]); }
    private function user(string $role, string $email = 'user@example.test'): User {
        $u = User::factory()->create(['email'=>$email,'password'=>Hash::make('Password123!'),'role_id'=>Role::where('slug',$role)->value('id')]);
        if ($role === 'customer') CustomerProfile::create(['user_id'=>$u->id,'customer_number'=>'CUST-'.$u->id]);
        if ($role === 'vendor') VendorProfile::create(['user_id'=>$u->id,'business_name'=>'Vendor '.$u->id,'slug'=>'vendor-'.$u->id,'status'=>VendorStatus::Approved]);
        return $u->fresh(['role','vendorProfile','customerProfile']);
    }
    public function test_valid_and_invalid_login_and_logout(): void {
        $this->roles(); $user=$this->user('customer','ana@example.test');
        $this->post('/login',['email'=>$user->email,'password'=>'wrong'])->assertSessionHasErrors('email');
        $this->post('/login',['email'=>$user->email,'password'=>'Password123!'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user); $this->post('/logout')->assertRedirect('/login'); $this->assertGuest();
    }
    public function test_registration_assigns_fixed_roles_and_vendor_is_pending(): void {
        $this->roles();
        $this->post('/register/customer',['name'=>'New Customer','email'=>'new-customer@example.test','password'=>'Password123!','password_confirmation'=>'Password123!','role_id'=>Role::where('slug','administrator')->value('id')])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users',['email'=>'new-customer@example.test','role_id'=>Role::where('slug','customer')->value('id')]); Auth::logout();
        $this->post('/register/vendor',['name'=>'New Vendor','business_name'=>'New Vendor Supply','email'=>'new-vendor@example.test','password'=>'Password123!','password_confirmation'=>'Password123!'])->assertRedirect('/vendor/application');
        $this->assertDatabaseHas('vendor_profiles',['business_name'=>'New Vendor Supply','status'=>'pending']);
    }
    public function test_guest_pages_redirect_and_json_requests_return_401(): void { $this->get('/dashboard')->assertRedirect('/login'); $this->getJson('/cart')->assertUnauthorized(); }
    public function test_pending_vendor_is_blocked_from_vendor_dashboard(): void {
        $this->roles(); $user=$this->user('vendor'); $user->vendorProfile->update(['status'=>VendorStatus::Pending]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/vendor/application'); $this->actingAs($user)->get('/vendor/dashboard')->assertForbidden();
    }
    public function test_policies_block_cross_vendor_and_cross_role_access(): void {
        $this->roles(); $vendorA=$this->user('vendor','a@example.test'); $vendorB=$this->user('vendor','b@example.test'); $customer=$this->user('customer','c@example.test');
        $category=Category::create(['name'=>'Tools','slug'=>'tools','is_active'=>true]); $unit=Unit::create(['name'=>'Piece','abbreviation'=>'pc']);
        $product=Product::create(['vendor_id'=>$vendorA->vendorProfile->id,'category_id'=>$category->id,'unit_id'=>$unit->id,'sku'=>'A-001','name'=>'A Tool','slug'=>'a-tool','price'=>100,'status'=>'active']);
        $inventory=Inventory::create(['product_id'=>$product->id,'quantity'=>5,'reserved_quantity'=>0,'low_stock_threshold'=>2]);
        $this->assertTrue($vendorA->can('update',$product)); $this->assertFalse($vendorB->can('update',$product)); $this->assertFalse($customer->can('update',$product));
        $this->assertTrue($vendorA->can('update',$inventory)); $this->assertFalse($vendorB->can('update',$inventory));
    }
    public function test_cart_keys_are_isolated_per_authenticated_user(): void {
        $this->roles(); $a=$this->user('customer','a-cart@example.test'); $b=$this->user('customer','b-cart@example.test');
        $this->actingAs($a)->putJson('/cart',['product_id'=>7,'quantity'=>2])->assertOk(); $this->actingAs($b)->getJson('/cart')->assertJson(['items'=>[]]); $this->actingAs($a)->getJson('/cart')->assertJsonPath('items.7',2);
    }
}
