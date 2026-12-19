<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Task Scheduler (Cron Engine)
 */
class Scheduler
{
    /** @var array<int, array{name: string, task: callable, expression: string}> */
    private array $tasks = [];
    private int $lastIndex = -1;

    public function call(string $name, callable $callback): self
    {
        $this->tasks[] = [
            'name' => $name,
            'task' => $callback,
            'expression' => '* * * * *',
        ];
        $this->lastIndex = array_key_last($this->tasks);
        return $this;
    }

    public function cron(string $expression): self
    {
        if ($this->lastIndex >= 0) {
            $this->tasks[$this->lastIndex]['expression'] = $expression;
        }
        return $this;
    }

    public function everyMinute(): self { return $this->cron('* * * * *'); }
    public function everyFiveMinutes(): self { return $this->cron('*/5 * * * *'); }
    public function hourly(): self { return $this->cron('0 * * * *'); }
    public function daily(): self { return $this->cron('0 0 * * *'); }

    public function getTasks(): array
    {
        return $this->tasks;
    }

    public function runDue(?\DateTimeInterface $now = null, bool $force = false): array
    {
        $now ??= new \DateTimeImmutable();
        $executed = [];

        foreach ($this->tasks as $entry) {
            if ($force || $this->isDue($entry['expression'], $now)) {
                ($entry['task'])();
                $executed[] = $entry['name'];
            }
        }

        return $executed;
    }

    public function isDue(string $expression, \DateTimeInterface $now): bool
    {
        $parts = preg_split('/\s+/', trim($expression));
        if (!$parts || count($parts) !== 5) {
            return false;
        }

        $values = [
            (int)$now->format('i'),
            (int)$now->format('G'),
            (int)$now->format('j'),
            (int)$now->format('n'),
            (int)$now->format('w'),
        ];

        foreach ($parts as $i => $expr) {
            if (!$this->matchPart($expr, $values[$i])) {
                return false;
            }
        }
        return true;
    }

    private function matchPart(string $expr, int $value): bool
    {
        if ($expr === '*') return true;
        foreach (explode(',', $expr) as $segment) {
            if (str_starts_with($segment, '*/')) {
                $step = max(1, (int)substr($segment, 2));
                if ($value % $step === 0) return true;
            } elseif (str_contains($segment, '-')) {
                [$start, $end] = array_map('intval', explode('-', $segment, 2));
                if ($value >= $start && $value <= $end) return true;
            } elseif ((int)$segment === $value) {
                return true;
            }
        }
        return false;
    }
}
