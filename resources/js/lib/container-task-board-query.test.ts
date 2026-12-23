import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { buildContainerTasksQuery } from './container-task-board-query.ts';

const CHOICES = [
    {
        name: 'done tasks shown, as the container does by default',
        includeDone: true,
        showDoneByDefault: true,
        query: {},
    },
    {
        name: 'done tasks shown in a container that hides them',
        includeDone: true,
        showDoneByDefault: false,
        query: { include_done: '1' },
    },
    {
        name: 'done tasks hidden in a container that shows them',
        includeDone: false,
        showDoneByDefault: true,
        query: { include_done: '0' },
    },
    {
        name: 'done tasks hidden, as the container does by default',
        includeDone: false,
        showDoneByDefault: false,
        query: {},
    },
];

describe('buildContainerTasksQuery', () => {
    for (const { name, includeDone, showDoneByDefault, query } of CHOICES) {
        it(`sends include_done only when it differs from the default: ${name}`, () => {
            assert.deepEqual(
                buildContainerTasksQuery(includeDone, showDoneByDefault),
                query,
            );
        });

        it(`keeps the saved view: ${name}`, () => {
            assert.deepEqual(
                buildContainerTasksQuery(
                    includeDone,
                    showDoneByDefault,
                    'AB12CD34EF',
                ),
                { ...query, view: 'AB12CD34EF' },
            );
        });
    }
});
