<?php

namespace App\Modules\Reservations\Infrastructure\Form;

use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Staff\Domain\Entity\Employee;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

final class PublicReservationRequestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('clientName', TextType::class, [
                'label' => 'Nombre',
                'constraints' => [new NotBlank(), new Length(max: 120)],
            ])
            ->add('clientPhone', TextType::class, [
                'label' => 'Telefono',
                'constraints' => [new NotBlank(), new Length(max: 40)],
            ])
            ->add('service', EntityType::class, [
                'label' => 'Servicio',
                'class' => Service::class,
                'choices' => $options['services'],
                'choice_label' => 'name',
                'constraints' => [new NotNull()],
            ])
            ->add('employee', EntityType::class, [
                'label' => 'Profesional',
                'class' => Employee::class,
                'choices' => $options['employees'],
                'choice_label' => 'name',
                'placeholder' => 'Selecciona un profesional',
                'constraints' => [new NotNull()],
            ])
            ->add('startDateTime', DateTimeType::class, [
                'label' => 'Fecha y hora',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'constraints' => [new NotNull()],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Observaciones',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PublicReservationRequestFormData::class,
            'services' => [],
            'employees' => [],
        ]);

        $resolver->setAllowedTypes('services', 'array');
        $resolver->setAllowedTypes('employees', 'array');
    }
}
