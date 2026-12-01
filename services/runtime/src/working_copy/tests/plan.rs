//! Planning checkouts against a real `git`, with a local bare repository as
//! `origin`.

use serde_json::json;

use super::*;

fn plan_spec(setup: &Setup) -> PlanSpec {
    PlanSpec {
        repository: RepositoryRef {
            name: "acme/web".into(),
            clone_url: setup.origin.url(),
            task_id: "tsk0000001".into(),
        },
        default_branch: "main".into(),
        branch: "kviqi/tsk0000001".into(),
    }
}

#[test]
fn plans_on_the_default_branch_until_github_has_the_task_branch() {
    require_git!();
    let setup = Setup::new();
    let copies = setup.working_copies(&setup.gh(""));
    let main = setup.origin.git_in_origin(&["rev-parse", "main"]);
    let path = setup.data.path().join("work/plans/acme__web/tsk0000001");
    let (emit, events) = collect_events();

    {
        let plan = copies
            .prepare_plan(&plan_spec(&setup), &emit, &CancelToken::new())
            .unwrap();
        assert_eq!(plan.copy.path, path);
        assert_eq!(plan.branch, "main");
        assert_eq!(plan.copy.base, "refs/remotes/origin/main");
        assert_eq!(git_in(&path, &["rev-parse", "HEAD"]), main);
        assert_eq!(plan.copy.changes(&CancelToken::new()).unwrap(), None);
    }
    assert!(!path.exists(), "the planning worktree was left behind");
    assert_eq!(types_of(&events), ["git.fetching", "working_copy.created"]);
    assert_eq!(
        events.lock().unwrap()[1].1,
        json!({ "branch": "main", "commit": main, "base": "main" })
    );

    push_to_task_branch(&setup.origin, "main", "earlier.txt");
    let task_head = setup
        .origin
        .git_in_origin(&["rev-parse", "kviqi/tsk0000001"]);

    let plan = copies
        .prepare_plan(&plan_spec(&setup), &collect_events().0, &CancelToken::new())
        .unwrap();

    assert_eq!(plan.branch, "kviqi/tsk0000001");
    assert_eq!(git_in(&path, &["rev-parse", "HEAD"]), task_head);
    assert_eq!(
        git_in(&path, &["rev-parse", "--abbrev-ref", "HEAD"]),
        "HEAD",
        "the planning worktree is on a branch"
    );
    assert!(path.join("earlier.txt").is_file());
    let changes = plan.copy.changes(&CancelToken::new()).unwrap().unwrap();
    assert!(changes.contains("earlier.txt | 1 +"), "{changes}");
}

#[test]
fn never_plans_on_a_branch_whose_name_only_starts_with_the_tasks() {
    require_git!();
    let setup = Setup::new();
    let copies = setup.working_copies(&setup.gh(""));
    let main = setup.origin.git_in_origin(&["rev-parse", "main"]);
    setup
        .origin
        .push_files("kviqi/tsk0000001x", &[("other.txt", "x")]);
    let prepare = || {
        copies
            .prepare_plan(&plan_spec(&setup), &collect_events().0, &CancelToken::new())
            .unwrap()
    };

    let plan = prepare();

    assert_eq!(plan.branch, "main");
    assert_eq!(git_in(&plan.copy.path, &["rev-parse", "HEAD"]), main);
    drop(plan);

    push_to_task_branch(&setup.origin, "main", "earlier.txt");
    let task_head = setup
        .origin
        .git_in_origin(&["rev-parse", "kviqi/tsk0000001"]);

    let plan = prepare();

    assert_eq!(plan.branch, "kviqi/tsk0000001");
    assert_eq!(git_in(&plan.copy.path, &["rev-parse", "HEAD"]), task_head);
    drop(plan);

    setup
        .origin
        .git_in_origin(&["branch", "--delete", "--force", "kviqi/tsk0000001"]);

    let plan = prepare();

    assert_eq!(plan.branch, "main", "a deleted task branch was still used");
    assert_eq!(git_in(&plan.copy.path, &["rev-parse", "HEAD"]), main);
}

#[test]
fn a_second_planning_run_on_the_task_fails_fast_but_its_coding_worktree_is_free() {
    require_git!();
    let setup = Setup::new();
    let copies = setup.working_copies(&setup.gh(""));
    let (emit, _) = collect_events();
    let _first = copies
        .prepare_plan(&plan_spec(&setup), &emit, &CancelToken::new())
        .unwrap();

    let second = copies.prepare_plan(&plan_spec(&setup), &emit, &CancelToken::new());

    assert_eq!(
        failure_of(second),
        (
            "Another run is planning this task.".into(),
            "working_copy_busy"
        )
    );
    let coding = copies
        .prepare(&setup.spec(), &emit, &CancelToken::new())
        .unwrap();
    assert_eq!(
        git_in(&coding.path, &["rev-parse", "--abbrev-ref", "HEAD"]),
        "kviqi/tsk0000001"
    );
}

#[test]
fn fails_planning_runs_without_a_data_folder() {
    let setup = Setup::new();
    let copies = WorkingCopies::new(None, "git".into(), "gh".into(), &setup.origin.env());

    let (_, error_code) = failure_of(copies.prepare_plan(
        &plan_spec(&setup),
        &collect_events().0,
        &CancelToken::new(),
    ));

    assert_eq!(error_code, "working_copy_failed");
}
