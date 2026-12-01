# A Coder workspace that runs kviqi: a shared machine, so a stack's shared
# agents run here instead of on someone's laptop, or one person's own machine.
# The template holds no logins: Claude Code and GitHub are signed in inside the
# workspace, and stay in its home folder. See README.md.

terraform {
  required_providers {
    coder = {
      source = "coder/coder"
    }
    docker = {
      source = "kreuzwerker/docker"
    }
  }
}

variable "docker_socket" {
  description = "The Docker daemon to use. Leave empty for the default socket."
  type        = string
  default     = ""
}

provider "docker" {
  host = var.docker_socket != "" ? var.docker_socket : null
}

data "coder_provisioner" "me" {}
data "coder_workspace" "me" {}
data "coder_workspace_owner" "me" {}

data "coder_parameter" "kviqi_server" {
  name         = "kviqi_server"
  display_name = "kviqi server"
  description  = "The address of your kviqi server, such as https://kviqi.example.com."
  type         = "string"
  mutable      = true
  order        = 0
}

data "coder_parameter" "kviqi_token" {
  name         = "kviqi_token"
  display_name = "kviqi install token"
  description  = "From Runtimes: Add a shared machine for a shared one, or the token in Connect this computer's install command (after --token) for your own. It pairs this workspace once and is ignored afterwards, so it can stay or be cleared."
  type         = "string"
  default      = ""
  mutable      = true
  order        = 1
}

data "coder_parameter" "capacity" {
  name         = "capacity"
  display_name = "Runs at once"
  description  = "How many agent runs this workspace takes at the same time."
  type         = "number"
  default      = 2
  mutable      = true
  order        = 2
  validation {
    min = 1
    max = 8
  }
}

resource "coder_agent" "main" {
  arch = data.coder_provisioner.me.arch
  os   = "linux"

  env = {
    KVIQI_SERVER   = data.coder_parameter.kviqi_server.value
    KVIQI_TOKEN    = data.coder_parameter.kviqi_token.value
    KVIQI_CAPACITY = tostring(data.coder_parameter.capacity.value)
  }

  startup_script_behavior = "non-blocking"
  startup_script          = file("${path.module}/startup.sh")

  metadata {
    display_name = "kviqi"
    key          = "kviqi"
    script       = "$HOME/.local/bin/kviqi status 2>/dev/null | head -n 1 || echo 'Not paired'"
    interval     = 60
    timeout      = 5
  }

  metadata {
    display_name = "Memory"
    key          = "memory"
    script       = "coder stat mem"
    interval     = 30
    timeout      = 5
  }

  metadata {
    display_name = "Home disk"
    key          = "home_disk"
    script       = "coder stat disk --path $HOME"
    interval     = 600
    timeout      = 10
  }
}

# The home folder outlives the container, so the pairing, repositories and
# tool logins survive restarts and template updates.
resource "docker_volume" "home_volume" {
  name = "coder-${data.coder_workspace.me.id}-home"
  lifecycle {
    ignore_changes = all
  }
  labels {
    label = "coder.workspace_id"
    value = data.coder_workspace.me.id
  }
}

resource "docker_image" "main" {
  name = "coder-kviqi-${data.coder_workspace.me.id}"
  build {
    context = "${path.module}/build"
  }
  triggers = {
    dir_sha1 = sha1(join("", [for f in fileset(path.module, "build/*") : filesha1("${path.module}/${f}")]))
  }
}

resource "docker_container" "workspace" {
  count    = data.coder_workspace.me.start_count
  image    = docker_image.main.image_id
  name     = "coder-${data.coder_workspace_owner.me.name}-${lower(data.coder_workspace.me.name)}"
  hostname = data.coder_workspace.me.name
  # Inside the container, the Coder server on this host is host.docker.internal.
  entrypoint = ["sh", "-c", replace(coder_agent.main.init_script, "/localhost|127\\.0\\.0\\.1/", "host.docker.internal")]
  env        = ["CODER_AGENT_TOKEN=${coder_agent.main.token}"]
  # Docker's default 64 MB of /dev/shm is too little for a headless browser.
  shm_size = 1024

  host {
    host = "host.docker.internal"
    ip   = "host-gateway"
  }

  volumes {
    container_path = "/home/coder"
    volume_name    = docker_volume.home_volume.name
    read_only      = false
  }

  labels {
    label = "coder.workspace_id"
    value = data.coder_workspace.me.id
  }
}
