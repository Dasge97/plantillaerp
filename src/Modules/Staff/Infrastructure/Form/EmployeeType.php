<?php

namespace App\Modules\Staff\Infrastructure\Form;

use App\Modules\Services\Domain\Entity\Service;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class EmployeeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nombre',
                'constraints' => [new NotBlank(), new Length(max: 120)],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email de acceso',
                'constraints' => [new NotBlank(), new Email(), new Length(max: 180)],
            ])
            ->add('plainPassword', PasswordType::class, [
                'label' => $options['is_edit'] ? 'Nueva password (opcional)' : 'Password inicial',
                'required' => !$options['is_edit'],
                'empty_data' => '',
            ])
            ->add('services', EntityType::class, [
                'label' => 'Servicios asignados',
                'class' => Service::class,
                'choices' => $options['services'],
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => false,
                'required' => false,
            ])
            ->add('workdayStartTime', TimeType::class, [
                'label' => 'Hora de inicio',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('workdayEndTime', TimeType::class, [
                'label' => 'Hora de fin',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('worksOnMonday', CheckboxType::class, ['label' => 'Lunes', 'required' => false])
            ->add('worksOnTuesday', CheckboxType::class, ['label' => 'Martes', 'required' => false])
            ->add('worksOnWednesday', CheckboxType::class, ['label' => 'Miercoles', 'required' => false])
            ->add('worksOnThursday', CheckboxType::class, ['label' => 'Jueves', 'required' => false])
            ->add('worksOnFriday', CheckboxType::class, ['label' => 'Viernes', 'required' => false])
            ->add('worksOnSaturday', CheckboxType::class, ['label' => 'Sabado', 'required' => false])
            ->add('worksOnSunday', CheckboxType::class, ['label' => 'Domingo', 'required' => false])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Activo',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EmployeeFormData::class,
            'is_edit' => false,
            'services' => [],
        ]);

        $resolver->setAllowedTypes('is_edit', 'bool');
        $resolver->setAllowedTypes('services', 'array');
    }
}
