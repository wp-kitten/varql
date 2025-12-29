<?php

namespace App\VarQL;

use Illuminate\Support\Str;

class SchemaParser
{
    /**
     * Parse SQL files to extract table structures.
     */
    public function parseSqlFiles(string $directory): array
    {
        $schema = [];
        if (!is_dir($directory)) {
            return $schema;
        }

        $files = glob($directory . '/*.sql');
        foreach ($files as $file) {
            $content = file_get_contents($file);
            $schema = array_merge($schema, $this->parseSqlContent($content));
        }

        return $schema;
    }

    /**
     * Parse SQL content for CREATE TABLE statements.
     */
    public function parseSqlContent(string $content): array
    {
        $schema = [];

        // Match CREATE TABLE [IF NOT EXISTS] `table_name` ( ... )
        preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"\[]?([\w.]+)[`"\]]?\s*\((.*?)\);/is', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $tableName = $match[1];
            $columnBlock = $match[2];

            // Extract column names
            // This is a simplified regex: it looks for lines starting with a quoted or unquoted name
            preg_match_all('/^\s*[`"\[]?([\w]+)[`"\]]?\s+[\w]+/m', $columnBlock, $columnMatches);

            if (!empty($columnMatches[1])) {
                $schema[$tableName] = $columnMatches[1];
            }
        }

        return $schema;
    }
}
