Vagrant.configure("2") do |config|
    config.vm.box = "mysql_5.7_apache_2.4_php_7.3_magento_2.3.4-demo"
    config.vm.box_url = "https://www.googleapis.com/storage/v1/b/tofex_vm_box/o/mysql_5.7_apache_2.4_php_7.3_magento_2.3.4-demo.box?alt=media"
    config.vm.hostname = "magento"
    config.vm.network "forwarded_port", guest: 80, host: 80 # shop
    config.vm.network "forwarded_port", guest: 443, host: 443 # shop
    config.vm.network "forwarded_port", guest: 1080, host: 1080 # mail catcher
    config.vm.network "forwarded_port", guest: 3306, host: 3306 # mysql
    config.vm.synced_folder ".", "/var/www/magento/module", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./generated", "/var/www/magento/source/generated", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./src", "/var/www/magento/htdocs/app/code/Tofex/CatalogAdvancedFilter", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./var/log", "/var/www/magento/htdocs/var/log", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./var/report", "/var/www/magento/htdocs/var/report", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./vendor", "/var/www/magento/source/vendor", owner: "www-data", group: "www-data", create: true
    config.vm.provider "virtualbox" do |vb|
        vb.memory = 4096
        vb.cpus = 2
        vb.customize ["modifyvm", :id, "--natdnshostresolver1", "on"]
    end
    config.vm.provision "shell", path: "vagrant/vagrant.sh"
    config.ssh.insert_key = false
end
