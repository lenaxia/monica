<?php

namespace App\MCP\Contracts;

use App\Models\User;
use App\MCP\Responses\MCPResult;

/**
 * Interface for all MCP tools in the stateless architecture.
 *
 * In the stateless design (v3.0), the LLM maintains conversation context
 * and provides all necessary entity IDs in each request. Tools are simple
 * adapters that validate, transform, and route requests to Monica services.
 */
interface MCPTool
{
    /**
     * Get the tool schema for MCP clients.
     *
     * Returns the JSON Schema definition that AI clients use to
     * understand the tool's name, description, and parameters.
     *
     * @return array{
     *   name: string,
     *   description: string,
     *   inputSchema: array{
     *     type: string,
     *     properties: array<string, array>,
     *     required: array<string>
     *   }
     * }
     */
    public function getSchema(): array;

    /**
     * Execute the tool with given arguments (stateless).
     *
     * This is the main entry point called by MCP server when AI client
     * invokes this tool. Arguments have already been validated against
     * the schema by the MCP server.
     *
     * In the stateless design, the LLM provides all necessary context
     * (entity IDs, vault IDs, etc.) directly in the arguments array.
     *
     * @param array $arguments Arguments from AI client (validated, includes all entity IDs)
     * @param User $user Authenticated user
     * @return MCPResult Success or error result
     */
    public function handle(array $arguments, User $user): MCPResult;

    /**
     * Get required OAuth scopes for this tool.
     *
     * Used for permission pre-checks before calling handle().
     *
     * @return array<string> OAuth scope names
     */
    public function getRequiredScopes(): array;
}
