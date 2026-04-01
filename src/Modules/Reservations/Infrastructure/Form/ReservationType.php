<?php

namespace App\Modules\Reservations\Infrastructure\Form;

use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Staff\Domain\Entity\Employee;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

final class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('client', EntityType::class, [
                'label' => 'Cliente',
                'class' => Client::class,
                'choices' => $options['clients'],
                'choice_label' => 'name',
                'constraints' => [new NotNull()],
            ])
            ->add('service', EntityType::class, [
                'label' => 'Servicio',
                'class' => Service::class,
                'choices' => $options['services'],
                'choice_label' => 'name',
                'constraints' => [new NotNull()],
            ])
            ->add('employee', EntityType::class, [
                'label' => 'Empleado',
                'class' => Employee::class,
                'choices' => $options['employees'],
                'choice_label' => 'name',
                'constraints' => [new NotNull()],
            ])
            ->add('startDateTime', DateTimeType::class, [
                'label' => 'Inicio',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [new NotNull()],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Estado',
                'choices' => [
                    'Pendiente' => ReservationStatus::PENDING,
                    'Confirmada' => ReservationStatus::CONFIRMED,
                    'Cancelada' => ReservationStatus::CANCELLED,
                ],
            ])
            ->add('internalNotes', TextareaType::class, [
                'label' => 'Notas internas',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReservationFormData::class,
            'clients' => [],
            'services' => [],
            'employees' => [],
        ]);

        $resolver->setAllowedTypes('clients', 'array');
        $resolver->setAllowedTypes('services', 'array');
        $resolver->setAllowedTypes('employees', 'array');
    }
}
