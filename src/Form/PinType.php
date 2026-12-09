<?php

namespace App\Form;

use App\Entity\Pin;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

class PinType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $imageConstraints = [
            new Image(
                maxSize: '5M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                mimeTypesMessage: 'Formats acceptés : JPG, PNG, WebP ou GIF.',
                maxSizeMessage: 'L\'image ne doit pas dépasser {{ limit }} {{ suffix }}.',
                // Limite la mémoire nécessaire à la conversion en WebP (environ 5000 × 3200 px)
                maxPixels: 16_000_000,
                maxPixelsMessage: 'L\'image est trop grande ({{ pixels }} pixels, maximum {{ max_pixels }}).',
            ),
        ];
        if ($options['require_image']) {
            $imageConstraints[] = new NotNull(message: 'Ajoute une image à ton épingle.');
        }

        $builder
            ->add('imageFile', FileType::class, [
                'label' => $options['require_image'] ? 'Image' : 'Remplacer l\'image',
                'mapped' => false,
                'required' => $options['require_image'],
                'constraints' => $imageConstraints,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp,image/gif'],
                'help' => 'JPG, PNG, WebP ou GIF, 5 Mo maximum.',
            ])
            ->add('title', TextType::class, [
                'label' => 'Titre',
                'attr' => ['placeholder' => 'Ajoute un titre', 'maxlength' => 100],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['placeholder' => 'Dis-en plus sur ton épingle', 'rows' => 5, 'maxlength' => 1000],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Pin::class,
            'require_image' => true,
        ]);
        $resolver->setAllowedTypes('require_image', 'bool');
    }
}
