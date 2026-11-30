#include "config.h"

Config deviceConfig;

void loadDefaultConfig()
{
    deviceConfig.co2GoodMax = 800;
    deviceConfig.co2WarningMax = 1200;

    deviceConfig.uploadInterval = 30;
    deviceConfig.configSyncInterval = 60;

    deviceConfig.audioEnabled = true;
    deviceConfig.audioVolume = 20;

    deviceConfig.displayEnabled = true;

    deviceConfig.greenEnabled = true;
    deviceConfig.orangeEnabled = true;
    deviceConfig.redEnabled = true;
}