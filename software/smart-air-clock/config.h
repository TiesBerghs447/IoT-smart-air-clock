#ifndef CONFIG_H
#define CONFIG_H

struct Config
{
    int co2GoodMax;
    int co2WarningMax;

    int uploadInterval;
    int configSyncInterval;

    bool audioEnabled;
    int audioVolume;

    bool displayEnabled;

    bool greenEnabled;
    bool orangeEnabled;
    bool redEnabled;
};

extern Config deviceConfig;

void loadDefaultConfig();

#endif