<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Project files
    |--------------------------------------------------------------------------
    |
    | How big project files may be, and how they are read. They are kept on the
    | app's default disk (`FILESYSTEM_DISK`): the private `local` disk on your
    | machine, and the bucket Laravel Cloud attaches in production. Files are
    | never public: downloads go through kviqi, which checks who may see the
    | project first.
    |
    */

    'max_size_mb' => (int) env('FILES_MAX_SIZE_MB', 50),

    /** The most an upload through the personal MCP may be, since it comes as text or base64. */
    'mcp_max_size_mb' => (int) env('FILES_MCP_MAX_SIZE_MB', 10),

    /** The biggest PDF or image the stack's AI model is asked to read. */
    'ai_read_max_mb' => (int) env('FILES_AI_READ_MAX_MB', 10),

    /** How much of a text file is read for its summary and search. */
    'read_max_bytes' => 2 * 1024 * 1024,

    /** About how many characters a searchable part of a file has. */
    'chunk_characters' => 1500,

    /** How long a download link from the API or the MCP works. */
    'link_minutes' => 5,

    /** How long a deleted file's bytes are kept before `kviqi:purge-project-files` removes them. */
    'purge_after_days' => 30,

];
