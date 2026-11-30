<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Basket;
use App\Entity\BasketImage;
use App\Entity\Business;
use App\Entity\City;
use App\Entity\FoodCategory;
use App\Entity\Governorate;
use App\Entity\ImpactRecord;
use App\Entity\Merchant;
use App\Entity\PickupSlot;
use App\Entity\User;
use App\Enum\MerchantStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * All records created here are clearly labelled DEMONSTRATION data.
 * Never load fixtures in a production environment.
 */
final class AppFixtures extends Fixture
{
    public const DEMO_PASSWORD = 'Demo1234!';

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $governorates = $this->loadLocations($manager);
        $categories = $this->loadCategories($manager);
        $merchants = $this->loadMerchants($manager);
        $manager->flush();
        $this->loadBusinesses($manager, $merchants, $categories, $governorates['Tunis']);
        $this->loadImpact($manager);
        $manager->flush();
    }

    /** @return array<string, Governorate> */
    private function loadLocations(ObjectManager $manager): array
    {
        $data = [
            'Tunis' => ['Tunis', 'تونس', 'Tunis', ['Tunis', 'Le Bardo', 'Carthage', 'La Marsa', 'Sidi Bou Said']],
            'Ariana' => ['Ariana', 'أريانة', 'Ariana', ['Ariana', 'Raoued', 'La Soukra']],
            'Ben Arous' => ['Ben Arous', 'بن عروس', 'Ben Arous', ['Ben Arous', 'Radès', 'Hammam Lif']],
            'Manouba' => ['Manouba', 'منوبة', 'Manouba', ['Manouba', 'Douar Hicher']],
            'Sousse' => ['Sousse', 'سوسة', 'Sousse', ['Sousse', 'Hammam Sousse', 'Kalaa Kebira']],
            'Sfax' => ['Sfax', 'صفاقس', 'Sfax', ['Sfax', 'Sakiet Ezzit']],
            'Monastir' => ['Monastir', 'المنستير', 'Monastir', ['Monastir', 'Moknine', 'Téboulba']],
            'Nabeul' => ['Nabeul', 'نابل', 'Nabeul', ['Nabeul', 'Hammamet', 'Dar Chaabane']],
            'Bizerte' => ['Bizerte', 'بنزرت', 'Bizerte', ['Bizerte', 'Menzel Bourguiba']],
        ];

        $result = [];
        $index = 1;
        foreach ($data as $key => [$name, $nameAr, $nameEn, $cities]) {
            $governorate = new Governorate();
            $governorate->setName($name)->setNameAr($nameAr)->setNameEn($nameEn)->setCode('TN-'.str_pad((string) $index, 2, '0', \STR_PAD_LEFT));
            $manager->persist($governorate);
            foreach ($cities as $cityName) {
                $city = new City();
                $city->setGovernorate($governorate)
                    ->setName($cityName)
                    ->setNameEn($cityName)
                    ->setNameAr($cityName)
                    ->setSlug($this->slug($cityName));
                $manager->persist($city);
            }
            $result[$key] = $governorate;
            $index++;
        }

        return $result;
    }

    /** @return array<string, FoodCategory> */
    private function loadCategories(ObjectManager $manager): array
    {
        $data = [
            'boulangerie' => ['Boulangerie', 'Bakery', 'مخبوزات', 'croissant', 1],
            'restaurant' => ['Restaurant', 'Restaurant', 'مطاعم', 'utensils', 2],
            'patisserie' => ['Pâtisserie', 'Pastry shop', 'حلويات', 'cake', 3],
            'cafe' => ['Café', 'Café', 'مقهى', 'coffee', 4],
            'supermarche' => ['Supermarché', 'Supermarket', 'سوبرماركت', 'shopping-basket', 5],
            'hotel' => ['Hôtel', 'Hotel', 'فندق', 'hotel', 6],
        ];

        $result = [];
        foreach ($data as $slug => [$name, $nameEn, $nameAr, $icon, $position]) {
            $category = new FoodCategory();
            $category->setName($name)->setNameEn($nameEn)->setNameAr($nameAr)
                ->setSlug($slug)->setIcon($icon)->setPosition($position);
            $manager->persist($category);
            $result[$slug] = $category;
        }

        return $result;
    }

    /** @return array<int, Merchant> */
    private function loadMerchants(ObjectManager $manager): array
    {
        $merchants = [];
        $data = [
            ['amel@demo.baraka.tn', 'Amel', 'Ben Salem', 'Maison Amel', MerchantStatus::Approved],
            ['karim@demo.baraka.tn', 'Karim', 'Trabelsi', 'Karim Boulangerie', MerchantStatus::Approved],
            ['sonia@demo.baraka.tn', 'Sonia', 'Mansouri', 'Le Jardin de Sonia', MerchantStatus::Approved],
            ['nabil@demo.baraka.tn', 'Nabil', 'Ghedira', 'Nabil Traiteur', MerchantStatus::Pending],
        ];

        foreach ($data as [$email, $first, $last, $company, $status]) {
            $roles = MerchantStatus::Approved === $status ? ['ROLE_USER', 'ROLE_MERCHANT'] : ['ROLE_USER'];
            $user = $this->user($email, $first, $last, $roles);
            $manager->persist($user);
            $merchant = new Merchant();
            $merchant->setUser($user)->setCompanyName($company)->setStatus($status)
                ->setTaxId('TN'.random_int(10000000, 99999999));
            if (MerchantStatus::Approved === $status) {
                $merchant->review(MerchantStatus::Approved, 'Démonstration : dossier approuvé.');
            }
            $user->setMerchant($merchant);
            $manager->persist($merchant);
            $merchants[] = $merchant;
        }

        $manager->persist($this->user('client@demo.baraka.tn', 'Lina', 'Bouzid', ['ROLE_USER']));

        return $merchants;
    }

    /** @param array<string, FoodCategory> $categories */
    private function loadBusinesses(ObjectManager $manager, array $merchants, array $categories, Governorate $governorate): void
    {
        $cities = $manager->getRepository(City::class)->findAll();
        $cityByName = [];
        foreach ($cities as $city) {
            $cityByName[$city->getName()] = $city;
        }

        $data = [
            [
                'merchant' => 0, 'name' => 'Maison Amel', 'category' => 'restaurant', 'city' => 'Tunis',
                'description' => "Cuisine tunisienne généreuse et familiale au cœur de Tunis. Chaque jour, nous préparons des plateaux et des plats du jour en quantité raisonnable : ce qui reste trouve une seconde vie dans un panier BARAKA.",
                'address' => '12 rue des Agneaux, 1000 Tunis', 'lat' => 36.8005, 'lng' => 10.1805,
                'cover' => '/images/hero-table.jpg', 'logo' => '/images/couscous.jpg',
                'instructions' => 'Présentez votre code de retrait à l’accueil. Retrait au comptoir BARAKA, au rez-de-chaussée.',
                'baskets' => [
                    ['Couscous au poulet — portion individuelle', 'Couscous maison, poulet et légumes de saison — 1 portion.', '/images/couscous.jpg', 18000, 12500, 6, 1, 18, 19],
                    ['Ojja merguez — portion individuelle', 'Ojja aux merguez, tomate et œuf — 1 portion.', '/images/hero-bowl.jpg', 16000, 11000, 4, 2, 12, 13],
                ],
            ],
            [
                'merchant' => 1, 'name' => 'Karim Boulangerie', 'category' => 'boulangerie', 'city' => 'La Marsa',
                'description' => 'Une boulangerie de quartier reconnue pour ses pains croustillants, ses croissants feuilletés et ses brioches du matin. Les invendus de la journée sont proposés en paniers surprises le soir.',
                'address' => '8 avenue de la Liberté, 2070 La Marsa', 'lat' => 36.8700, 'lng' => 10.3260,
                'cover' => '/images/bakery.jpg', 'logo' => '/images/bread.jpg',
                'instructions' => 'Retrait directement à la boulangerie, après 18h. Montrez le code sur votre téléphone.',
                'baskets' => [
                    ['Lot pain complet et baguettes', '1 pain complet et 2 baguettes du jour.', '/images/bread.jpg', 12000, 8000, 8, 1, 18, 19],
                    ['Lot croissants et pains au chocolat', '4 croissants et 2 pains au chocolat.', '/images/pastry.jpg', 14500, 9500, 5, 2, 17, 18],
                ],
            ],
            [
                'merchant' => 2, 'name' => 'Le Jardin de Sonia', 'category' => 'patisserie', 'city' => 'Carthage',
                'description' => 'Pâtisserie artisanale et salon de thé. Entremets, tartes et petits gâteaux préparés chaque matin avec des produits locaux de saison.',
                'address' => '3 rue Hannibal, 2016 Carthage', 'lat' => 36.8560, 'lng' => 10.3220,
                'cover' => '/images/pastry.jpg', 'logo' => '/images/dessert.jpg',
                'instructions' => 'Retrait dans la boutique principale. Le code de retrait est à présenter au comptoir.',
                'baskets' => [
                    ['Boîte de pâtisseries assorties', '2 éclairs, 2 tartelettes et 4 petits fours.', '/images/dessert.jpg', 24000, 16000, 4, 1, 16, 17],
                ],
            ],
            [
                'merchant' => 0, 'name' => 'Carrefour Market Lac', 'category' => 'supermarche', 'city' => 'Tunis',
                'description' => 'Un supermarché de proximité engagé dans la réduction du gaspillage : fruits, légumes, produits frais et épicerie non vendus sont regroupés dans des paniers à prix réduit.',
                'address' => 'Centre commercial Lac, 1053 Tunis', 'lat' => 36.8120, 'lng' => 10.1800,
                'cover' => '/images/market.jpg', 'logo' => '/images/produce.jpg',
                'instructions' => 'Retrait au service accueil, niveau 0. Présentez votre code de retrait et une pièce d’identité.',
                'baskets' => [
                    ['Lot de fruits et légumes de saison', '2 pommes, 2 oranges, 3 carottes et 3 tomates.', '/images/produce.jpg', 20000, 13500, 10, 1, 19, 20],
                    ['Lot de produits d’épicerie', '1 paquet de pâtes, 1 boîte de tomates et 1 boîte de pois chiches.', '/images/market.jpg', 15000, 10000, 7, 2, 18, 19],
                ],
            ],
            [
                'merchant' => 2, 'name' => 'Café Medina', 'category' => 'cafe', 'city' => 'Tunis',
                'description' => 'Café convivial dans une maison traditionnelle. Thé, café, pâtisseries et sandwichs préparés quotidiennement.',
                'address' => '25 rue de la Medina, 1000 Tunis', 'lat' => 36.7970, 'lng' => 10.1700,
                'cover' => '/images/coffee.jpg', 'logo' => '/images/coffee.jpg',
                'instructions' => 'Retrait à la terrasse, sur présentation du code.',
                'baskets' => [
                    ['Lot de pâtisseries du café', '2 parts de cake et 2 croissants.', '/images/coffee.jpg', 10000, 6500, 6, 1, 17, 18],
                ],
            ],
            [
                'merchant' => 0, 'name' => 'Hôtel Dar El Anda', 'category' => 'hotel', 'city' => 'Hammamet',
                'description' => 'Hôtel familial à Hammamet. Le buffet du petit-déjeuner et la cuisine du restaurant proposent chaque jour des surplus de qualité.',
                'address' => 'Route de la Marina, 8050 Hammamet', 'lat' => 36.4000, 'lng' => 10.6100,
                'cover' => '/images/hotel.jpg', 'logo' => '/images/breakfast.jpg',
                'instructions' => 'Retrait à la réception de l’hôtel, sur présentation du code de retrait.',
                'baskets' => [
                    ['Lot petit-déjeuner tunisien', 'Mlawi, œufs, olives, fromage et yaourt.', '/images/breakfast.jpg', 22000, 15000, 5, 2, 8, 9],
                ],
            ],
        ];

        foreach ($data as $index => $item) {
            $business = new Business();
            $business->setMerchant($merchants[$item['merchant']])
                ->setCategory($categories[$item['category']])
                ->setCity($cityByName[$item['city']] ?? $cityByName['Tunis'])
                ->setName($item['name'])
                ->setSlug($this->slug($item['name']))
                ->setDescription($item['description'])
                ->setAddress($item['address'])
                ->setLatitude($item['lat'])
                ->setLongitude($item['lng'])
                ->setCoverPath($item['cover'])
                ->setLogoPath($item['logo'])
                ->setPickupInstructions($item['instructions'])
                ->setPhone('+216 7'.random_int(1000000, 9999999))
                ->setVerifiedAt(new \DateTimeImmutable('-30 days'))
                ->recalculateRating(round(4.2 + ($index * 0.08), 2), 12 + $index * 7);
            $manager->persist($business);

            foreach ($item['baskets'] as $basketData) {
                [$title, $description, $image, $original, $price, $quantity, $dayOffset, $startHour, $endHour] = $basketData;
                $start = new \DateTimeImmutable('+'.$dayOffset.' day '.$startHour.':00');
                $end = new \DateTimeImmutable('+'.$dayOffset.' day '.$endHour.':00');
                $basket = new Basket();
                $basket->setBusiness($business)
                    ->setTitle($title)
                    ->setDescription($description)
                    ->setOriginalPrice($original)
                    ->setPrice($price)
                    ->setQuantityTotal($quantity)
                    ->setQuantityAvailable($quantity)
                    ->setPickupStart($start)
                    ->setPickupEnd($end)
                    ->setImagePath($image)
                    ->setIsActive(true);
                $manager->persist($basket);

                $imageEntity = new BasketImage();
                $imageEntity->setBasket($basket)->setPath($image)->setAlt($title)->setPosition(0);
                $manager->persist($imageEntity);

                $slot = new PickupSlot();
                $slot->setBasket($basket)->setStartsAt($start)->setEndsAt($end)
                    ->setCapacity($quantity)->setQuantityAvailable($quantity);
                $manager->persist($slot);
                $basket->addSlot($slot);
            }
        }
    }

    private function loadImpact(ObjectManager $manager): void
    {
        $record = new ImpactRecord();
        $record->setRecordedAt(new \DateTimeImmutable('today'))
            ->setMealsSaved(18420)
            ->setActiveBusinesses(126)
            ->setActiveCustomers(4320)
            ->setCo2SavedKg(27630)
            ->setLabel('Données de démonstration');
        $manager->persist($record);
    }

    /** @param list<string> $roles */
    private function user(string $email, string $firstName, string $lastName, array $roles): User
    {
        $user = new User();
        $user->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles($roles)
            ->setLocale('fr')
            ->setEmailVerifiedAt(new \DateTimeImmutable('-40 days'))
            ->setPhone('+216 5'.random_int(1000000, 9999999));
        $user->setPassword($this->passwordHasher->hashPassword($user, self::DEMO_PASSWORD));

        return $user;
    }

    private function slug(string $value): string
    {
        $transliterated = \function_exists('transliterator_transliterate')
            ? (transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $value) ?: strtolower($value))
            : strtolower($value);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $transliterated) ?: 'item';

        return trim($slug, '-');
    }
}
