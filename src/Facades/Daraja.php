<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Facades;

use Atendwa\MpesaArtisan\Services\AccountBalance;
use Atendwa\MpesaArtisan\Services\B2BExpressCheckOut;
use Atendwa\MpesaArtisan\Services\B2C;
use Atendwa\MpesaArtisan\Services\B2CTopUp;
use Atendwa\MpesaArtisan\Services\BillManager;
use Atendwa\MpesaArtisan\Services\Bonga;
use Atendwa\MpesaArtisan\Services\BusinessBuyGoods;
use Atendwa\MpesaArtisan\Services\BusinessPayBill;
use Atendwa\MpesaArtisan\Services\DynamicQR;
use Atendwa\MpesaArtisan\Services\Lookup;
use Atendwa\MpesaArtisan\Services\PullTransactions;
use Atendwa\MpesaArtisan\Services\RegisterC2BUrls;
use Atendwa\MpesaArtisan\Services\Reversal;
use Atendwa\MpesaArtisan\Services\StandingOrder;
use Atendwa\MpesaArtisan\Services\STK;
use Atendwa\MpesaArtisan\Services\STKQuery;
use Atendwa\MpesaArtisan\Services\TaxRemittance;
use Atendwa\MpesaArtisan\Services\TransactionStatus;
use Illuminate\Support\Facades\Facade;

/**
 * @method static DynamicQR dynamicQr()
 * @method static STK stk()
 * @method static STKQuery stkQuery()
 * @method static RegisterC2BUrls registerC2BUrls()
 * @method static B2C b2c()
 * @method static AccountBalance accountBalance()
 * @method static Reversal reversal()
 * @method static TransactionStatus transactionStatus()
 * @method static B2BExpressCheckOut b2BExpressCheckout()
 * @method static BusinessPayBill businessPayBill()
 * @method static BusinessBuyGoods businessBuyGoods()
 * @method static TaxRemittance taxRemittance()
 * @method static B2CTopUp b2cTopUp()
 * @method static StandingOrder standingOrder()
 * @method static Bonga bonga()
 * @method static PullTransactions pullTransactions()
 * @method static BillManager billManager()
 * @method static Lookup lookup()
 */
class Daraja extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Atendwa\MpesaArtisan\Core\Daraja::class;
    }
}
