<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class RunawayDevilDefaultTheme extends AbstractMigration {
    public function up(): void {
        // First, remove default from all existing stylesheets
        $this->execute("UPDATE stylesheets SET `Default` = '0' WHERE `Default` = '1'");
        
        // Check if runaway_devil already exists
        $row = $this->query("SELECT * FROM stylesheets WHERE `Name` = 'Runaway Devil'")->fetch(\PDO::FETCH_NUM);
        if ($row === false) {
            // Insert the new runaway_devil theme as default
            $this->table('stylesheets')->insert([
                [
                    'Name' => 'Runaway Devil', 
                    'Description' => 'Runaway Devil - Dark theme with skull gazelle logo',
                    'Default' => '1',
                    'theme' => 'dark'
                ]
            ])->save();
        } else {
            // If it exists, just make it default
            $this->execute("UPDATE stylesheets SET `Default` = '1', theme = 'dark' WHERE `Name` = 'Runaway Devil'");
        }
    }

    public function down(): void {
        // Remove runaway_devil theme and restore ApolloStage as default
        $this->execute("DELETE FROM stylesheets WHERE `Name` = 'Runaway Devil'");
        $this->execute("UPDATE stylesheets SET `Default` = '1' WHERE `Name` = 'ApolloStage'");
    }
}