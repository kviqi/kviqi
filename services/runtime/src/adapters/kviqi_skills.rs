//! The skills a run gets from kviqi: its agent's own, its project's and its
//! workspace's, which the server resolves and sends in the run's manifest.
//! They're written as `SKILL.md` folders in the run's private folder, for a
//! tool that loads skills, beside the repository's own.

use std::fs;
use std::io;
use std::path::{Component, Path};

use kviqi_api::generated::agent_runtime::{RunManifestData, RunSkillData};

use crate::private_fs::create_private_dir;

/// Writes each of the manifest's skills into its own folder in `into`, and
/// says how many it wrote. A skill whose name or a file whose path isn't a
/// plain one is left out: the manifest is the server's word, but a path
/// must never leave the folder.
pub fn write_kviqi_skills(manifest: &RunManifestData, into: &Path) -> io::Result<usize> {
    let skills = manifest.skills.as_deref().unwrap_or_default();
    let mut written = 0;

    for skill in skills.iter().filter(|skill| is_skill_name(&skill.name)) {
        let folder = into.join(&skill.name);
        create_private_dir(&folder, true)?;
        fs::write(folder.join("SKILL.md"), skill_file(skill))?;

        for file in skill
            .files
            .iter()
            .filter(|file| is_relative_path(&file.path))
        {
            let path = folder.join(&file.path);
            if let Some(parent) = path.parent() {
                create_private_dir(parent, true)?;
            }
            fs::write(path, &file.content)?;
        }
        written += 1;
    }

    Ok(written)
}

/// A skill's `SKILL.md`: front matter with its name and description, then
/// its instructions.
fn skill_file(skill: &RunSkillData) -> String {
    format!(
        "---\nname: {}\ndescription: {}\n---\n\n{}\n",
        skill.name,
        yaml_string(&skill.description),
        skill.instructions.trim_end()
    )
}

/// `text` on one line, as a double-quoted YAML string: a JSON string is one.
fn yaml_string(text: &str) -> String {
    serde_json::Value::from(text.split_whitespace().collect::<Vec<_>>().join(" ")).to_string()
}

/// Lowercase letters and digits with single hyphens between, at most 64.
fn is_skill_name(name: &str) -> bool {
    !name.is_empty()
        && name.len() <= 64
        && name.split('-').all(|part| {
            !part.is_empty()
                && part
                    .chars()
                    .all(|c| c.is_ascii_lowercase() || c.is_ascii_digit())
        })
}

/// A relative path of plain names, none hidden, that stays in its folder.
fn is_relative_path(path: &str) -> bool {
    !path.is_empty()
        && path != "SKILL.md"
        && Path::new(path)
            .components()
            .all(|component| match component {
                Component::Normal(name) => name.to_str().is_some_and(|name| {
                    !name.starts_with('.')
                        && name
                            .chars()
                            .all(|c| c.is_ascii_alphanumeric() || "_.-".contains(c))
                }),
                _ => false,
            })
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::temp_dir::TempDir;
    use kviqi_api::generated::agent_runtime::RunSkillFileData;
    use serde_json::json;

    fn manifest_with(skills: Vec<RunSkillData>) -> RunManifestData {
        RunManifestData {
            run: "run0000001".into(),
            attempt: "att0000001".into(),
            prompt: "Do it".into(),
            agent: json!({}),
            context: None,
            gateway: None,
            skills: Some(skills),
            github: None,
        }
    }

    fn skill(name: &str, files: &[(&str, &str)]) -> RunSkillData {
        RunSkillData {
            name: name.into(),
            description: "Use for \"release\" notes.\nOn release day.".into(),
            instructions: "List what changed.\n".into(),
            files: files
                .iter()
                .map(|(path, content)| RunSkillFileData {
                    path: (*path).into(),
                    content: (*content).into(),
                })
                .collect(),
        }
    }

    #[test]
    fn writes_each_skill_as_a_skill_md_folder_with_its_files() {
        let folder = TempDir::new("kviqi-skills-").unwrap();
        let manifest = manifest_with(vec![skill(
            "release-notes",
            &[("references/template.md", "# Template")],
        )]);

        let written = write_kviqi_skills(&manifest, folder.path()).unwrap();

        assert_eq!(written, 1);
        assert_eq!(
            fs::read_to_string(folder.path().join("release-notes/SKILL.md")).unwrap(),
            "---\nname: release-notes\ndescription: \"Use for \\\"release\\\" notes. On release day.\"\n---\n\nList what changed.\n"
        );
        assert_eq!(
            fs::read_to_string(folder.path().join("release-notes/references/template.md")).unwrap(),
            "# Template"
        );
    }

    #[test]
    fn leaves_out_names_and_paths_that_are_not_plain() {
        let folder = TempDir::new("kviqi-skills-").unwrap();
        let manifest = manifest_with(vec![
            skill("../escape", &[]),
            skill("Bad Name", &[]),
            skill(
                "ok",
                &[
                    ("../secret", "x"),
                    ("/etc/passwd", "x"),
                    (".hidden", "x"),
                    ("SKILL.md", "x"),
                    ("notes.md", "kept"),
                ],
            ),
        ]);

        let written = write_kviqi_skills(&manifest, folder.path()).unwrap();

        assert_eq!(written, 1);
        let mut names: Vec<String> = fs::read_dir(folder.path().join("ok"))
            .unwrap()
            .map(|entry| entry.unwrap().file_name().to_string_lossy().into_owned())
            .collect();
        names.sort();
        assert_eq!(names, ["SKILL.md", "notes.md"]);
        assert!(!folder.path().join("secret").exists());
    }

    #[test]
    fn writes_nothing_without_skills() {
        let folder = TempDir::new("kviqi-skills-").unwrap();
        let mut manifest = manifest_with(vec![]);
        manifest.skills = None;

        assert_eq!(write_kviqi_skills(&manifest, folder.path()).unwrap(), 0);
    }
}
