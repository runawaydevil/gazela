<?php

namespace Gazelle;

use Gazelle\DB\Mysql;
use Gazelle\DB\Pg;
use Gazelle\Exception\DatabaseException;

/**
 * MigrationManager handles automated database migrations for both MySQL and PostgreSQL
 * with dependency-aware ordering, rollback capabilities, and status tracking.
 */
class MigrationManager extends Base {
    private const MIGRATION_PHASES = [
        'mysql_phase1' => [
            'config' => PHINX_MYSQL,
            'description' => 'MySQL Phase 1 migrations'
        ],
        'postgresql' => [
            'config' => 'misc/phinx-pg.php',
            'description' => 'PostgreSQL migrations'
        ],
        'mysql_phase2' => [
            'config' => 'misc/my2-phinx.php',
            'description' => 'MySQL Phase 2 migrations'
        ]
    ];

    private array $migrationStatus = [];
    private array $executionLog = [];
    private bool $dryRun = false;

    public function __construct(
        private readonly bool $enableRollback = true,
        private readonly int $timeoutSeconds = 300
    ) {
        parent::__construct();
    }

    /**
     * Set dry run mode - migrations will be validated but not executed
     */
    public function setDryRun(bool $dryRun): static {
        $this->dryRun = $dryRun;
        return $this;
    }

    /**
     * Get current migration status for all phases
     */
    public function getStatus(): array {
        $this->migrationStatus = [];
        
        foreach (self::MIGRATION_PHASES as $phase => $config) {
            $this->migrationStatus[$phase] = $this->getPhaseStatus($config['config']);
        }
        
        return $this->migrationStatus;
    }

    /**
     * Get migration status for a specific phase
     */
    private function getPhaseStatus(string $configPath): array {
        if (!file_exists($configPath)) {
            throw new DatabaseException("Migration config file not found: $configPath");
        }

        $command = BIN_PHINX . ' status -c ' . escapeshellarg($configPath) . ' --format=json';
        $output = shell_exec($command . ' 2>&1');
        
        if ($output === null) {
            throw new DatabaseException("Failed to execute phinx status command");
        }

        // Extract JSON from output (phinx may output other text before JSON)
        $lines = explode("\n", trim($output));
        $jsonLine = end($lines);
        
        $status = json_decode($jsonLine, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new DatabaseException("Failed to parse phinx status output: " . json_last_error_msg());
        }

        return [
            'migrations' => $status['migrations'] ?? [],
            'pending' => $this->getPendingMigrations($status['migrations'] ?? []),
            'executed' => $this->getExecutedMigrations($status['migrations'] ?? [])
        ];
    }

    /**
     * Get list of pending migrations from status array
     */
    private function getPendingMigrations(array $migrations): array {
        return array_filter($migrations, fn($migration) => 
            !empty($migration) && ($migration['migration_status'] ?? '') === 'down'
        );
    }

    /**
     * Get list of executed migrations from status array
     */
    private function getExecutedMigrations(array $migrations): array {
        return array_filter($migrations, fn($migration) => 
            !empty($migration) && ($migration['migration_status'] ?? '') === 'up'
        );
    }

    /**
     * Check if there are any pending migrations across all phases
     */
    public function hasPendingMigrations(): bool {
        $status = $this->getStatus();
        
        foreach ($status as $phaseStatus) {
            if (!empty($phaseStatus['pending'])) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Execute all pending migrations in dependency-aware order
     */
    public function migrate(): array {
        $this->executionLog = [];
        $this->log("Starting migration process", 'info');

        if ($this->dryRun) {
            $this->log("DRY RUN MODE - No migrations will be executed", 'warning');
        }

        try {
            // Validate database connections before starting
            $this->validateConnections();

            // Execute migrations in dependency order
            foreach (self::MIGRATION_PHASES as $phase => $config) {
                $this->executePhase($phase, $config);
            }

            $this->log("Migration process completed successfully", 'success');
            return [
                'success' => true,
                'log' => $this->executionLog,
                'status' => $this->getStatus()
            ];

        } catch (\Exception $e) {
            $this->log("Migration failed: " . $e->getMessage(), 'error');
            
            if ($this->enableRollback && !$this->dryRun) {
                $this->log("Attempting rollback...", 'warning');
                $this->rollback();
            }

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'log' => $this->executionLog
            ];
        }
    }

    /**
     * Execute migrations for a specific phase
     */
    private function executePhase(string $phase, array $config): void {
        $this->log("Executing phase: {$config['description']}", 'info');

        $phaseStatus = $this->getPhaseStatus($config['config']);
        $pendingMigrations = $phaseStatus['pending'];

        if (empty($pendingMigrations)) {
            $this->log("No pending migrations for phase: $phase", 'info');
            return;
        }

        $this->log("Found " . count($pendingMigrations) . " pending migrations", 'info');

        if ($this->dryRun) {
            foreach ($pendingMigrations as $migration) {
                $this->log("Would execute: " . ($migration['migration_name'] ?? 'unknown'), 'info');
            }
            return;
        }

        // Execute the migrations
        $command = BIN_PHINX . ' migrate -c ' . escapeshellarg($config['config']);
        $this->log("Executing command: $command", 'debug');

        $output = $this->executeCommand($command);
        $this->log("Migration output: $output", 'debug');

        // Verify migrations were applied
        $newStatus = $this->getPhaseStatus($config['config']);
        if (!empty($newStatus['pending'])) {
            throw new DatabaseException("Some migrations failed to execute in phase: $phase");
        }

        $this->log("Phase completed successfully: $phase", 'success');
    }

    /**
     * Rollback migrations to a specific target or previous state
     */
    public function rollback(?string $target = null): array {
        $this->executionLog = [];
        $this->log("Starting rollback process", 'warning');

        if (!$this->enableRollback) {
            throw new DatabaseException("Rollback is disabled");
        }

        try {
            // Rollback in reverse order
            $phases = array_reverse(self::MIGRATION_PHASES, true);
            
            foreach ($phases as $phase => $config) {
                $this->rollbackPhase($phase, $config, $target);
            }

            $this->log("Rollback completed successfully", 'success');
            return [
                'success' => true,
                'log' => $this->executionLog
            ];

        } catch (\Exception $e) {
            $this->log("Rollback failed: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'log' => $this->executionLog
            ];
        }
    }

    /**
     * Rollback a specific phase
     */
    private function rollbackPhase(string $phase, array $config, ?string $target): void {
        $this->log("Rolling back phase: {$config['description']}", 'warning');

        $command = BIN_PHINX . ' rollback -c ' . escapeshellarg($config['config']);
        if ($target) {
            $command .= ' -t ' . escapeshellarg($target);
        }

        $output = $this->executeCommand($command);
        $this->log("Rollback output: $output", 'debug');
        $this->log("Phase rollback completed: $phase", 'success');
    }

    /**
     * Validate database connections for all configured databases
     */
    private function validateConnections(): void {
        $this->log("Validating database connections", 'info');

        // Test MySQL connection
        try {
            $mysql = new Mysql(MYSQL_DB, MYSQL_RW_USER, MYSQL_RW_PASS, MYSQL_HOST, MYSQL_PORT, MYSQL_SOCK);
            $mysql->prepared_query("SELECT 1");
            $this->log("MySQL connection validated", 'success');
        } catch (\Exception $e) {
            throw new DatabaseException("MySQL connection failed: " . $e->getMessage());
        }

        // Test PostgreSQL connection
        try {
            $pg = new Pg(PG_RW_DSN);
            $pg->prepared_query("SELECT 1");
            $this->log("PostgreSQL connection validated", 'success');
        } catch (\Exception $e) {
            throw new DatabaseException("PostgreSQL connection failed: " . $e->getMessage());
        }
    }

    /**
     * Execute a shell command with timeout and error handling
     */
    private function executeCommand(string $command): string {
        $descriptors = [
            0 => ['pipe', 'r'],  // stdin
            1 => ['pipe', 'w'],  // stdout
            2 => ['pipe', 'w']   // stderr
        ];

        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            throw new DatabaseException("Failed to execute command: $command");
        }

        // Close stdin
        fclose($pipes[0]);

        // Set timeout
        $startTime = time();
        $output = '';
        $error = '';

        while (true) {
            if (time() - $startTime > $this->timeoutSeconds) {
                proc_terminate($process);
                throw new DatabaseException("Command timeout after {$this->timeoutSeconds} seconds");
            }

            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }

            usleep(100000); // 0.1 second
        }

        // Read output and error
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            throw new DatabaseException("Command failed with exit code $exitCode: $error");
        }

        return $output;
    }

    /**
     * Log a message with timestamp and level
     */
    private function log(string $message, string $level = 'info'): void {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = [
            'timestamp' => $timestamp,
            'level' => $level,
            'message' => $message
        ];
        
        $this->executionLog[] = $logEntry;
        
        // Also log to error_log in development
        if (DEBUG_MODE) {
            error_log("[$timestamp] [$level] MigrationManager: $message");
        }
    }

    /**
     * Get detailed migration information including file paths and dependencies
     */
    public function getMigrationDetails(): array {
        $details = [];
        
        foreach (self::MIGRATION_PHASES as $phase => $config) {
            $details[$phase] = [
                'config_path' => $config['config'],
                'description' => $config['description'],
                'status' => $this->getPhaseStatus($config['config'])
            ];
        }
        
        return $details;
    }

    /**
     * Check if a specific migration exists and its status
     */
    public function getMigrationInfo(string $migrationName): ?array {
        foreach (self::MIGRATION_PHASES as $phase => $config) {
            $status = $this->getPhaseStatus($config['config']);
            
            foreach ($status['migrations'] as $migration) {
                if (($migration['migration_name'] ?? '') === $migrationName) {
                    return [
                        'phase' => $phase,
                        'status' => $migration['migration_status'] ?? 'unknown',
                        'migration_id' => $migration['migration_id'] ?? null,
                        'start_time' => $migration['start_time'] ?? null,
                        'end_time' => $migration['end_time'] ?? null
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Get execution log
     */
    public function getExecutionLog(): array {
        return $this->executionLog;
    }
}