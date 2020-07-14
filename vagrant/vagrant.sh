#!/bin/bash -e

installPath="/opt/install/scripts"

if [[ ! -d "${installPath}/.git" ]] && [[ ! -d "${installPath}/project" ]]; then
    rm -rf "${installPath}"
    mkdir -p "${installPath}"
    chown -R vagrant: "${installPath}"
    git clone git@bitbucket.org:tofex/1200117-install.git "${installPath}"
fi

if [[ -d "${installPath}/.git" ]]; then
    cd "${installPath}"
    branch=master
    test "$(git rev-parse --abbrev-ref HEAD)" == "${branch}" || (test "$(git rev-parse --verify --quiet ${branch})" && git checkout ${branch} || git checkout -b ${branch} remotes/origin/${branch})
    git pull
fi

"${installPath}/project/12001/1200113/magento2/vagrant.sh"
"${installPath}/project/12001/1200113/magento2/module.sh"
