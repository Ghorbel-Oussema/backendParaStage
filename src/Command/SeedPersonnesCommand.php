<?php
namespace App\Command;

use App\Entity\Personne;
use Doctrine\ORM\EntityManagerInterface;
use Faker\Factory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class SeedPersonnesCommand extends Command
{
    protected static $defaultName = 'app:seed-personnes';
    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct();
        $this->em = $em;
    }

    protected function configure()
    {
        $this
            ->setDescription('Créer 10 000 personnes pour tester les performances avec et sans Redis');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $faker = Factory::create();
        $io->progressStart(10000);

        for ($i = 0; $i < 10000; $i++) {
            $personne = new Personne();
            $personne->setFirstname($faker->firstName());
            $personne->setName($faker->lastName());
            $personne->setAge(rand(18, 90));
            $personne->setPhone($faker->numerify('########'));

            $this->em->persist($personne);

            if ($i % 500 === 0) { // flush par lot pour performance
                $this->em->flush();
                $this->em->clear();
            }

            $io->progressAdvance();
        }

        $this->em->flush();
        $io->progressFinish();
        $io->success('10 000 personnes insérées avec succès !');

        return Command::SUCCESS;
    }
}
