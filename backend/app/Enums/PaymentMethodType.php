<?php

namespace App\Enums;

enum PaymentMethodType: string
{
    case BankTransfer = 'bank_transfer';
    case EWallet = 'e_wallet';
    case CashOnDelivery = 'cash_on_delivery';
    case CashUponPickup = 'cash_upon_pickup';
    case Card = 'card';
}
