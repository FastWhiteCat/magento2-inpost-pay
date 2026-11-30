<?php
declare(strict_types=1);

namespace InPost\InPostPay\Controller\OrderComplete;

use InPost\InPostPay\Api\Data\InPostPayQuoteInterface;
use InPost\InPostPay\Api\InPostPayOrderRepositoryInterface;
use InPost\InPostPay\Controller\WidgetController;
use InPost\InPostPay\Exception\PlacedOrderAccessDeniedException;
use InPost\InPostPay\Provider\Config\SuccessPageUrlConfigProvider;
use InPost\InPostPay\Service\Cart\BasketBindingApiKeyCookieService;
use InPost\InPostPay\Validator\PlacedOrderAccessValidator;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Psr\Log\LoggerInterface;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class Get extends WidgetController implements HttpGetActionInterface
{
    public const REDIRECT_RESULT_KEY = 'redirect';

    /**
     * @param Context $context
     * @param CheckoutSession $checkoutSession
     * @param Validator $formKeyValidator
     * @param JsonFactory $jsonFactory
     * @param LoggerInterface $logger
     * @param OrderRepositoryInterface $orderRepository
     * @param InPostPayOrderRepositoryInterface $inPostPayOrderRepository
     * @param SuccessPageUrlConfigProvider $successPageUrlConfigProvider
     * @param BasketBindingApiKeyCookieService $basketBindingApiKeyCookieService
     * @param EventManager $eventManager
     * @param CustomerSession $customerSession
     * @param PlacedOrderAccessValidator $placedOrderAccessValidator
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        Context $context,
        CheckoutSession $checkoutSession,
        Validator $formKeyValidator,
        JsonFactory $jsonFactory,
        LoggerInterface $logger,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly InPostPayOrderRepositoryInterface $inPostPayOrderRepository,
        private readonly SuccessPageUrlConfigProvider $successPageUrlConfigProvider,
        private readonly BasketBindingApiKeyCookieService $basketBindingApiKeyCookieService,
        private readonly EventManager $eventManager,
        private readonly CustomerSession $customerSession,
        private readonly PlacedOrderAccessValidator $placedOrderAccessValidator
    ) {
        parent::__construct($context, $checkoutSession, $formKeyValidator, $jsonFactory, $logger);
    }

    public function execute(): Json
    {
        if ($failedFormKeyValidationResult = $this->getFailedFormKeyValidationResult()) {
            return $failedFormKeyValidationResult;
        }

        try {
            $basketBindingApiKey = $this->request->getParam(InPostPayQuoteInterface::BASKET_BINDING_API_KEY);
            $basketBindingApiKey = is_scalar($basketBindingApiKey) ? (string)$basketBindingApiKey : '';

            if ($basketBindingApiKey) {
                $inPostPayOrder = $this->inPostPayOrderRepository->getByBasketBindingApiKey($basketBindingApiKey);
                $order = $this->orderRepository->get($inPostPayOrder->getOrderId());
                $this->placedOrderAccessValidator->validate(
                    $order,
                    $inPostPayOrder,
                    $this->getRequesterCustomerId(),
                    $this->getRequesterQuoteId()
                );

                $this->checkoutSession->setLastQuoteId($order->getQuoteId());
                $this->checkoutSession->setLastSuccessQuoteId($order->getQuoteId());
                $this->checkoutSession->setLastOrderId($order->getEntityId());
                $this->checkoutSession->setLastRealOrderId($order->getIncrementId());
                $this->checkoutSession->setLastOrderStatus($order->getStatus());
                $this->basketBindingApiKeyCookieService->deleteBasketBindingKeyCookie();

                $this->eventManager->dispatch(
                    'inpost_pay_order_success_action',
                    ['order' => $order]
                );

                $result = [
                    self::SUCCESS_RESULT_KEY => true,
                    self::REDIRECT_RESULT_KEY => $this->successPageUrlConfigProvider->getOrderSuccessPageUrl($order)
                ];
            } else {
                $result = [
                    self::SUCCESS_RESULT_KEY => false,
                    self::ERROR_RESULT_KEY => __('Empty Basket Binding API Key.')->render()
                ];
            }
        } catch (PlacedOrderAccessDeniedException $e) {
            $result = [
                self::SUCCESS_RESULT_KEY => false,
                self::ERROR_RESULT_KEY => $e->getMessage()
            ];
        } catch (NoSuchEntityException $e) {
            // Exception message is not logged on purpose, it may contain the Basket Binding API Key.
            $this->logger->info('Placed order data requested for unknown Basket Binding API Key or missing order.');

            $result = [
                self::SUCCESS_RESULT_KEY => false,
                self::ERROR_RESULT_KEY => (new PlacedOrderAccessDeniedException())->getMessage()
            ];
        } catch (LocalizedException $e) {
            $this->logger->error($e->getMessage(), $e->getTrace());

            $result = [
                self::SUCCESS_RESULT_KEY => false,
                self::ERROR_RESULT_KEY => $e->getMessage()
            ];
        }

        return $this->jsonFactory->create()->setData($result);
    }

    private function getRequesterCustomerId(): ?int
    {
        $customerId = $this->customerSession->getCustomerId();

        return $this->customerSession->isLoggedIn() && is_scalar($customerId) ? (int)$customerId : null;
    }

    /**
     * Quote ID is taken from session on purpose. Calling getQuote() would load the already inactive quote
     * and reset the session quote ID.
     *
     * @return int|null
     */
    private function getRequesterQuoteId(): ?int
    {
        $quoteId = $this->checkoutSession->getQuoteId();

        return is_scalar($quoteId) && (int)$quoteId > 0 ? (int)$quoteId : null;
    }
}
