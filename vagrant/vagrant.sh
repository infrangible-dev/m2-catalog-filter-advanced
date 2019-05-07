#!/bin/bash -e

# Pre conditions:
#   - Virtual Box

installPath="/opt/install/scripts"

if [[ ! -d "${installPath}/.git" ]] && [[ ! -d "${installPath}/project" ]]; then
    rm -rf "${installPath}"
    mkdir -p "${installPath}"
    chown -R vagrant: "${installPath}"
    git clone ssh://git@git.tofex.de:7999/tofex_12001/1200117_install.git "${installPath}"
fi

if [[ -d "${installPath}/.git" ]]; then
    cd "${installPath}"
    branch=master
    test $(git rev-parse --abbrev-ref HEAD) == "${branch}" || (test $(git rev-parse --verify --quiet ${branch}) && git checkout ${branch} || git checkout -b ${branch} remotes/origin/${branch})
    git pull
fi

rm -rf /var/www/magento/source/generated/*
rm -rf /var/www/magento/source/vendor/*

sudo -H -u www-data bash -c "module-install"

mcc

cd /var/www/magento/htdocs
sudo -H -u www-data bash -c "bin/magento module:enable --clear-static-content --all"
sudo -H -u www-data bash -c "bin/magento setup:upgrade"
sudo -H -u www-data bash -c "bin/magento setup:di:compile"

mcs
