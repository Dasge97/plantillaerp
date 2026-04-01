<?php

namespace App\Modules\Inventory\Infrastructure\Controller;

use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Inventory\Domain\Entity\InventoryMovement;
use App\Modules\Notifications\Application\NotificationService;
use App\Modules\Inventory\Domain\Entity\InventoryItem;
use App\Modules\Inventory\Domain\Entity\Product;
use App\Modules\Inventory\Infrastructure\Persistence\Doctrine\InventoryItemRepository;
use App\Modules\Inventory\Infrastructure\Persistence\Doctrine\InventoryMovementRepository;
use App\Modules\Inventory\Infrastructure\Persistence\Doctrine\ProductRepository;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/inventory/products')]
final class ProductController extends AbstractController
{
    use AuthenticatedUserTrait;

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly InventoryItemRepository $inventoryItemRepository,
        private readonly InventoryMovementRepository $inventoryMovementRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly NotificationService $notificationService,
    ) {
    }

    #[Route('', name: 'app_inventory_products_index', methods: ['GET'])]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $company = $this->getAuthenticatedUser()->getCompany();
        $products = $this->productRepository->findBy(['company' => $company], ['name' => 'ASC']);

        return $this->render('inventory/products/index.html.twig', [
            'products' => $products,
            'items' => $this->inventoryItemRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_inventory_products_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $company = $this->getAuthenticatedUser()->getCompany();

        $product = new Product($company, '', '');
        $form = $this->createFormBuilder($product)
            ->add('sku', TextType::class, ['label' => 'SKU'])
            ->add('name', TextType::class, ['label' => 'Nombre'])
            ->add('description', TextareaType::class, ['label' => 'Descripción', 'required' => false])
            ->add('stockMinimum', IntegerType::class, [
                'label' => 'Stock mínimo',
                'mapped' => false,
                'data' => 0,
                'attr' => ['min' => 0],
            ])
            ->add('stockCurrent', IntegerType::class, [
                'label' => 'Stock inicial',
                'mapped' => false,
                'required' => false,
                'data' => 0,
                'attr' => ['min' => 0],
            ])
            ->add('save', SubmitType::class, ['label' => 'Guardar'])
            ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $product->describe($product->getDescription());
            $this->entityManager->persist($product);
            $item = $this->inventoryItemRepository->findOneByProduct($product) ?? new InventoryItem($product);
            $item->setStockMinimum((int) $form->get('stockMinimum')->getData());
            $initialStock = (int) $form->get('stockCurrent')->getData();
            if ($initialStock > 0) {
                $item->setStockCurrent($initialStock);
            }
            $this->entityManager->persist($item);
            $this->entityManager->flush();

            $this->addFlash('success', 'Producto creado.');

            return $this->redirectToRoute('app_inventory_products_index');
        }

        return $this->render('inventory/products/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nuevo producto',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_inventory_products_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $product = $this->productRepository->find($id);
        if (!$product instanceof Product) {
            throw $this->createNotFoundException('Producto no encontrado.');
        }
        $item = $this->inventoryItemRepository->findOneByProduct($product) ?? new InventoryItem($product);

        $form = $this->createFormBuilder($product)
            ->add('sku', TextType::class, ['label' => 'SKU'])
            ->add('name', TextType::class, ['label' => 'Nombre'])
            ->add('description', TextareaType::class, ['label' => 'Descripción', 'required' => false])
            ->add('stockMinimum', IntegerType::class, [
                'label' => 'Stock mínimo',
                'mapped' => false,
                'data' => $item->getStockMinimum(),
            ])
            ->add('save', SubmitType::class, ['label' => 'Guardar'])
            ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $item->setStockMinimum((int) $form->get('stockMinimum')->getData());
            $this->entityManager->persist($product);
            $this->entityManager->persist($item);
            $this->entityManager->flush();

            $this->addFlash('success', 'Producto actualizado.');

            return $this->redirectToRoute('app_inventory_products_index');
        }

        return $this->render('inventory/products/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar producto',
        ]);
    }

    #[Route('/{id}/adjust', name: 'app_inventory_products_adjust', methods: ['GET', 'POST'])]
    public function adjust(string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $product = $this->productRepository->find($id);
        if (!$product instanceof Product) {
            throw $this->createNotFoundException('Producto no encontrado.');
        }
        $item = $this->inventoryItemRepository->findOneByProduct($product) ?? new InventoryItem($product);
        $movements = $this->inventoryMovementRepository->findRecentByItem($item, 50);

        $form = $this->createFormBuilder()
            ->add('type', ChoiceType::class, [
                'label' => 'Movimiento',
                'choices' => [
                    'Entrada' => InventoryMovement::TYPE_IN,
                    'Salida' => InventoryMovement::TYPE_OUT,
                    'Ajuste' => InventoryMovement::TYPE_ADJUST,
                ],
            ])
            ->add('quantity', IntegerType::class, ['label' => 'Cantidad'])
            ->add('reason', TextareaType::class, ['label' => 'Motivo', 'required' => false])
            ->add('save', SubmitType::class, ['label' => 'Aplicar'])
            ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $type = (string) $form->get('type')->getData();
            $quantity = (int) $form->get('quantity')->getData();
            $reason = (string) $form->get('reason')->getData();
            if ($quantity < 1) {
                $this->addFlash('error', 'La cantidad debe ser positiva.');
                return $this->redirectToRoute('app_inventory_products_adjust', ['id' => $id]);
            }

            try {
                $movement = new InventoryMovement($item, $type, $quantity);
                $movement->setReason($reason);
                $movement->setUser($this->getAuthenticatedUser());

                switch ($type) {
                    case InventoryMovement::TYPE_IN:
                        $item->increase($quantity);
                        break;
                    case InventoryMovement::TYPE_OUT:
                        $item->decrease($quantity);
                        break;
                    case InventoryMovement::TYPE_ADJUST:
                        $item->adjust($quantity);
                        break;
                }

                $this->entityManager->persist($item);
                $this->entityManager->persist($movement);
                $this->entityManager->flush();

                // Alerta de stock bajo (demo)
                $this->notificationService->sendStockLow($product->getCompany(), $product, $item);

                $this->addFlash('success', 'Movimiento registrado.');
            } catch (LogicException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }

            return $this->redirectToRoute('app_inventory_products_index');
        }

        return $this->render('inventory/products/adjust.html.twig', [
            'form' => $form->createView(),
            'product' => $product,
            'item' => $item,
            'movements' => $movements,
        ]);
    }
}
