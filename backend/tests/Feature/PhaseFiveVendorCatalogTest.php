<?php

namespace Tests\Feature;

use App\Enums\VendorStatus;
use App\Models\{Category, Inventory, Product, Role, Unit, User, VendorProfile};
use App\Notifications\LowStockNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Hash, Storage};
use Tests\TestCase;

class PhaseFiveVendorCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function roles(): void
    {
        Role::insert([
            ['name'=>'Administrator','slug'=>'administrator','created_at'=>now(),'updated_at'=>now()],
            ['name'=>'Vendor','slug'=>'vendor','created_at'=>now(),'updated_at'=>now()],
            ['name'=>'Customer','slug'=>'customer','created_at'=>now(),'updated_at'=>now()],
        ]);
    }

    private function vendor(string $email = 'vendor@example.test'): User
    {
        $user = User::factory()->create(['email'=>$email,'password'=>Hash::make('Password123!'),'role_id'=>Role::where('slug','vendor')->value('id')]);
        VendorProfile::create(['user_id'=>$user->id,'business_name'=>'Vendor '.$user->id,'slug'=>'vendor-'.$user->id,'status'=>VendorStatus::Approved]);
        return $user->fresh(['role','vendorProfile']);
    }

    private function catalog(): array
    {
        $category=Category::create(['name'=>'Tools','slug'=>'tools','is_active'=>true]);
        $unit=Unit::create(['name'=>'Piece','abbreviation'=>'pc']);
        return [$category,$unit];
    }

    private function product(User $vendor, int $quantity = 10, int $threshold = 3): Product
    {
        [$category,$unit]=$this->catalog();
        $product=Product::create(['vendor_id'=>$vendor->vendorProfile->id,'category_id'=>$category->id,'unit_id'=>$unit->id,'sku'=>'SKU-'.$vendor->id.'-'.uniqid(),'name'=>'Demo Product','slug'=>'demo-product-'.uniqid(),'price'=>120.50,'minimum_order_quantity'=>2,'description'=>'Demo']);
        $product->inventory()->create(['quantity'=>$quantity,'reserved_quantity'=>0,'low_stock_threshold'=>$threshold]);
        return $product->fresh(['inventory','vendor']);
    }

    public function test_product_creation_validates_and_creates_initial_inventory_transactionally(): void
    {
        $this->roles(); $vendor=$this->vendor(); [$category,$unit]=$this->catalog();
        $this->actingAs($vendor)->post(route('vendor.products.store'),['name'=>'Bulk Cable','sku'=>'CAB-001','category_id'=>$category->id,'unit_id'=>$unit->id,'price'=>'49.95','minimum_order_quantity'=>5,'initial_inventory'=>24,'low_stock_threshold'=>4,'status'=>'draft'])->assertRedirect();
        $product=Product::where('sku','CAB-001')->first();
        $this->assertNotNull($product); $this->assertDatabaseHas('inventories',['product_id'=>$product->id,'quantity'=>24,'low_stock_threshold'=>4]);
        $this->actingAs($vendor)->post(route('vendor.products.store'),['name'=>'Invalid','sku'=>'BAD-001','category_id'=>$category->id,'unit_id'=>$unit->id,'price'=>'-1','minimum_order_quantity'=>0])->assertSessionHasErrors(['price','minimum_order_quantity']);
        $this->assertDatabaseMissing('products',['sku'=>'BAD-001']);
    }

    public function test_image_upload_uses_safe_generated_storage_and_enforces_image_validation(): void
    {
        Storage::fake('public'); $this->roles(); $vendor=$this->vendor(); $product=$this->product($vendor);
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file=UploadedFile::fake()->createWithContent('product.png',$png);
        $this->actingAs($vendor)->post(route('vendor.products.images.store',$product),['image'=>$file,'alt_text'=>'Demo item'])->assertRedirect();
        $image=$product->images()->first(); $this->assertNotNull($image); Storage::disk('public')->assertExists($image->path); $this->assertTrue($image->is_primary);
        $this->actingAs($vendor)->post(route('vendor.products.images.store',$product),['image'=>UploadedFile::fake()->create('bad.pdf',100,'application/pdf')])->assertSessionHasErrors('image');
    }

    public function test_vendor_ownership_blocks_other_vendor_from_viewing_or_modifying_records(): void
    {
        $this->roles(); $a=$this->vendor('a@example.test'); $b=$this->vendor('b@example.test'); $product=$this->product($a);
        $this->actingAs($b)->get(route('vendor.products.show',$product))->assertForbidden();
        $this->actingAs($b)->put(route('vendor.products.update',$product),['name'=>'Hijack','sku'=>$product->sku,'category_id'=>$product->category_id,'unit_id'=>$product->unit_id,'price'=>1,'minimum_order_quantity'=>1])->assertForbidden();
        $this->actingAs($b)->get(route('vendor.inventory.index',['q'=>$product->sku]))->assertDontSee($product->name);
    }

    public function test_inventory_adjustment_creates_movement_and_updates_asynchronously(): void
    {
        $this->roles(); $vendor=$this->vendor(); $product=$this->product($vendor,10,3);
        $response=$this->actingAs($vendor)->postJson(route('vendor.inventory.adjust',$product->inventory),['type'=>'restock','quantity'=>5,'reason'=>'Supplier delivery']);
        $response->assertOk()->assertJsonPath('inventory.quantity',15);
        $this->assertDatabaseHas('stock_movements',['inventory_id'=>$product->inventory->id,'quantity_delta'=>5,'quantity_before'=>10,'quantity_after'=>15,'notes'=>'Supplier delivery']);
    }

    public function test_negative_stock_and_missing_adjustment_reason_are_rejected(): void
    {
        $this->roles(); $vendor=$this->vendor(); $product=$this->product($vendor,2,1);
        $this->actingAs($vendor)->postJson(route('vendor.inventory.adjust',$product->inventory),['type'=>'adjustment','quantity'=>-3,'reason'=>'Shrinkage'])->assertStatus(422);
        $this->actingAs($vendor)->postJson(route('vendor.inventory.adjust',$product->inventory),['type'=>'adjustment','quantity'=>-1])->assertStatus(422);
        $this->assertDatabaseCount('stock_movements',0); $this->assertDatabaseHas('inventories',['id'=>$product->inventory->id,'quantity'=>2]);
    }

    public function test_low_stock_notification_is_created_once_per_threshold_crossing(): void
    {
        $this->roles(); $vendor=$this->vendor(); $product=$this->product($vendor,10,5);
        $this->actingAs($vendor)->postJson(route('vendor.inventory.adjust',$product->inventory),['type'=>'adjustment','quantity'=>-6,'reason'=>'Count correction'])->assertOk();
        $this->actingAs($vendor)->postJson(route('vendor.inventory.adjust',$product->inventory),['type'=>'adjustment','quantity'=>-1,'reason'=>'Another correction'])->assertOk();
        $this->assertDatabaseCount('notifications',1); $this->assertDatabaseHas('notifications',['notifiable_id'=>$vendor->id]);
    }

    public function test_out_of_stock_transition_creates_a_distinct_alert(): void
    {
        $this->roles(); $vendor=$this->vendor(); $product=$this->product($vendor,2,1);
        $this->actingAs($vendor)->postJson(route('vendor.inventory.adjust',$product->inventory),['type'=>'adjustment','quantity'=>-2,'reason'=>'Count correction'])->assertOk();
        $this->assertDatabaseHas('notifications',['notifiable_id'=>$vendor->id,'data->kind'=>'out_of_stock']);
    }
}
