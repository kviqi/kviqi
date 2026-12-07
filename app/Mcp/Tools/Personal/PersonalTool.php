<?php

namespace App\Mcp\Tools\Personal;

use App\Mcp\Tools\KviqiTool;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

/**
 * A tool only the personal MCP server has. It acts as the signed-in person, and makes
 * the same `Gate` check as the API route it mirrors before calling the same action.
 */
abstract class PersonalTool extends KviqiTool
{
    /**
     * Said in the description of every tool that deletes, so the AI asks first.
     */
    protected const string CONFIRM_FIRST_NOTE = 'This cannot be undone: confirm with the person before calling it.';

    /**
     * The signed-in person, limited to their own stack: a platform admin acts as a stack
     * admin here, so neither the actions nor `Gate::before` reach other stacks.
     *
     * @throws AuthenticationException
     */
    protected function person(): User
    {
        return $this->access->viewer();
    }

    /**
     * The same check the API route makes.
     *
     * @param  mixed  $arguments  the model or class the ability is about
     *
     * @throws AuthorizationException|AuthenticationException
     */
    protected function authorize(string $ability, mixed $arguments = []): void
    {
        Gate::forUser($this->person())->authorize($ability, $arguments);
    }

    /**
     * A record by its id, found the way the API's route binding finds it, so it is in
     * the person's stack and, where the model says so, visible to them.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  string  $argument  the argument that holds the id, which also names the record in errors
     * @return TModel
     *
     * @throws AuthorizationException when there is none, so its existence is not revealed
     */
    protected function requested(Request $request, string $model, string $argument): Model
    {
        return $this->find($model, $this->idArgument($request, $argument), $argument);
    }

    /**
     * A record by its id, as `requested()` finds it.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @return TModel
     *
     * @throws AuthorizationException when there is none, so its existence is not revealed
     */
    protected function find(string $model, string $id, string $kind): Model
    {
        $found = (new $model)->resolveRouteBinding($id);

        return $found instanceof $model ? $found : throw new AuthorizationException("No {$kind} {$id} is visible to you.");
    }

    /**
     * The agent the `agent` argument names, if the person may do `$ability` to it.
     *
     * @throws AuthorizationException|AuthenticationException
     */
    protected function requestedAgent(Request $request, string $ability): AiAgent
    {
        $agent = $this->requested($request, AiAgent::class, 'agent');
        $this->authorize($ability, $agent);

        return $agent;
    }

    /**
     * The agents' own users' emails. Which agents the person may newly assign is the
     * action's rule, as in the task sheet. Used where agents are assigned by id.
     *
     * @param  list<string>  $agentIds
     * @param  string  $argument  the argument that holds the ids, which names them in errors
     * @return list<string>
     *
     * @throws ValidationException when one of them is not an agent in the stack
     */
    protected function agentEmails(array $agentIds, string $argument = 'agent_ids'): array
    {
        if ($agentIds === []) {
            return [];
        }

        $emails = AiAgent::query()
            ->whereIn('public_id', $agentIds)
            ->with('user')
            ->get()
            ->map(fn (AiAgent $agent): ?string => $agent->user?->email)
            ->filter()
            ->values();

        if ($emails->count() !== count(array_unique($agentIds))) {
            throw ValidationException::withMessages([$argument => ['One or more agents were not found.']]);
        }

        return array_values($emails->all());
    }
}
