<?php

namespace App\Core\Company\Infrastructure\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

final class CompanySettingsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nombre del negocio',
                'constraints' => [new NotBlank(), new Length(max: 120)],
            ])
            ->add('slug', TextType::class, [
                'label' => 'Slug interno',
                'constraints' => [new NotBlank(), new Length(max: 80)],
            ])
            ->add('timezone', TextType::class, [
                'label' => 'Zona horaria',
                'constraints' => [new NotBlank(), new Length(max: 80)],
            ])
            ->add('currency', TextType::class, [
                'label' => 'Moneda',
                'constraints' => [new NotBlank(), new Length(min: 3, max: 3)],
            ])
            ->add('contactPhone', TextType::class, [
                'label' => 'Telefono de contacto',
                'required' => false,
                'constraints' => [new Length(max: 40)],
            ])
            ->add('bookingIntervalMinutes', IntegerType::class, [
                'label' => 'Intervalo base de agenda (minutos)',
                'constraints' => [new Positive()],
            ])
            ->add('brandPrimaryColor', ColorType::class, [
                'label' => 'Color principal',
            ])
            ->add('brandAccentColor', ColorType::class, [
                'label' => 'Color de acento',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CompanySettingsFormData::class,
        ]);
    }
}
