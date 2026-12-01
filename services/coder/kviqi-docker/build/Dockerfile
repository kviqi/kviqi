# The workspace image: the tools a coding agent needs to clone, build and test
# a repository. Claude Code and kviqi are not here: the startup script installs
# them into the home volume, where they keep their logins and update themselves.
# Add your own projects' tools below.
FROM ubuntu:26.04

ARG DEBIAN_FRONTEND=noninteractive

# Ubuntu 26.04 has PHP 8.5 and Node.js 22 itself, so the build needs no
# outside archive but GitHub's. Retries ride out an archive's brief hiccups.
RUN echo 'Acquire::Retries "5";' > /etc/apt/apt.conf.d/80-retries \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        bash ca-certificates curl git gnupg jq less openssh-client ripgrep \
        sudo unzip zip \
    # The GitHub CLI from GitHub's own archive.
    && curl -fsSL https://cli.github.com/packages/githubcli-archive-keyring.gpg \
        -o /usr/share/keyrings/githubcli-archive-keyring.gpg \
    && echo "deb [arch=$(dpkg --print-architecture) signed-by=/usr/share/keyrings/githubcli-archive-keyring.gpg] https://cli.github.com/packages stable main" \
        > /etc/apt/sources.list.d/github-cli.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        gh nodejs npm \
        php8.5-cli php8.5-bcmath php8.5-curl php8.5-gd php8.5-intl php8.5-mbstring \
        php8.5-mysql php8.5-pgsql php8.5-sqlite3 php8.5-xml php8.5-zip \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://getcomposer.org/installer \
    | php -- --install-dir=/usr/local/bin --filename=composer

# Coder runs the workspace as this user, with its home on a volume.
RUN useradd --create-home --shell /bin/bash coder \
    && echo 'coder ALL=(ALL) NOPASSWD:ALL' > /etc/sudoers.d/coder \
    && chmod 0440 /etc/sudoers.d/coder

USER coder
WORKDIR /home/coder
