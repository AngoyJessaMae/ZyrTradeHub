<?php

namespace App\Notifications;

use App\Models\{Inventory, Product};
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    public function __construct(public Product $product, public Inventory $inventory) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toDatabase(object $notifiable): array
    {
        return ['kind'=>$this->inventory->quantity===0?'out_of_stock':'low_stock','message'=>$this->inventory->quantity===0?'A product is out of stock.':'A product is running low.','url'=>'/vendor/inventory','inventory_id'=>$this->inventory->id,'product_id'=>$this->product->id,'product_name'=>$this->product->name,'quantity'=>$this->inventory->quantity,'threshold'=>$this->inventory->low_stock_threshold];
    }
}
