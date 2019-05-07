Vagrant.configure("2") do |config|
    config.vm.box = "apache_2.4_php_7.0_mysql_5.6_magento_2.2.6-demo"
    config.vm.box_url = "http://tubuntu.net.tofex.de/apache_2.4_php_7.0_mysql_5.6_magento_2.2.6-demo.box"
    config.vm.hostname = "magento"
    config.vm.network "forwarded_port", guest: 80, host: 80 # shop http access
    config.vm.network "forwarded_port", guest: 443, host: 443 # shop https access
    config.vm.network "forwarded_port", guest: 1080, host: 1080 # mail catcher web interface
    config.vm.network "forwarded_port", guest: 3306, host: 3306 # mysql data connection
    config.vm.synced_folder ".", "/var/www/magento/module", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./generated", "/var/www/magento/source/generated", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./src", "/var/www/magento/htdocs/app/code/Tofex/CatalogAdvancedFilter", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./var/log", "/var/www/magento/htdocs/var/log", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./var/report", "/var/www/magento/htdocs/var/report", owner: "www-data", group: "www-data", create: true
    config.vm.synced_folder "./vendor", "/var/www/magento/source/vendor", owner: "www-data", group: "www-data", create: true
    config.vm.provider "virtualbox" do |vb|
        vb.memory = 4096
        vb.cpus = 4
        vb.customize ["modifyvm", :id, "--natdnshostresolver1", "on"]
    end
    config.vm.provision "shell", path: "vagrant/vagrant.sh"
    config.ssh.insert_key = false
end
