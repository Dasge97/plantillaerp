<?php

namespace App\Modules\Scheduling\Infrastructure\Command;

use App\Core\Company\Infrastructure\Persistence\Doctrine\CompanyRepository;
use App\Modules\Scheduling\Application\AgendaBuilder;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:agenda:rebuild', description: 'Rebuild agenda blocks for a date range')]
final class AgendaRebuildCommand extends Command
{
    public function __construct(private readonly AgendaBuilder $agendaBuilder, private readonly CompanyRepository $companyRepository)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('from', null, InputOption::VALUE_OPTIONAL, 'Fecha/hora inicio', 'today 00:00:00')
            ->addOption('to', null, InputOption::VALUE_OPTIONAL, 'Fecha/hora fin', 'today 23:59:59')
            ->addOption('employee', null, InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY, 'ID de empleado(s)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $company = $this->companyRepository->findDefaultCompany();
        if (null === $company) {
            $output->writeln('<error>No hay empresa configurada.</error>');

            return Command::FAILURE;
        }

        $from = $this->parseDate((string) $input->getOption('from'), 'today 00:00:00');
        $to = $this->parseDate((string) $input->getOption('to'), 'today 23:59:59');
        $employeeIds = array_filter((array) $input->getOption('employee'));

        $this->agendaBuilder->rebuildRange($company, $from, $to, $employeeIds);

        $output->writeln(sprintf('Agenda recalculada de %s a %s', $from->format('Y-m-d H:i'), $to->format('Y-m-d H:i')));

        return Command::SUCCESS;
    }

    private function parseDate(string $value, string $fallback): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable('' === $value ? $fallback : $value);
        } catch (\Throwable) {
            return new DateTimeImmutable($fallback);
        }
    }
}
