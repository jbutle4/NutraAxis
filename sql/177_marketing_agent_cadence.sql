-- Research agent cadence: each interest at most every 21 days, 7 interests per daily run.
-- Idempotent: inserts the settings when missing and does not overwrite a later edit.

MERGE dbo.MktSetting AS target
USING (VALUES
    (N'research.agent_interval_days', N'21', N'Days before an agent-enabled interest is searched again. The daily job skips interests newer than this.'),
    (N'research.agent_max_interests', N'7', N'Most interests one daily research-agent run will search. Interests still due wait until the next day.')
) AS source (SettingKey, SettingValue, Description)
ON target.SettingKey = source.SettingKey
WHEN NOT MATCHED THEN
    INSERT (SettingKey, SettingValue, Description) VALUES (source.SettingKey, source.SettingValue, source.Description);
GO

UPDATE dbo.MktSetting
SET Description = N'Most items the research agent may return for one interest. Also caps web searches (at least 3). How often an interest is searched is research.agent_interval_days; how many interests one morning covers is research.agent_max_interests.'
WHERE SettingKey = N'research.agent_max_results'
  AND ISNULL(Description, N'') <> N'Most items the research agent may return for one interest. Also caps web searches (at least 3). How often an interest is searched is research.agent_interval_days; how many interests one morning covers is research.agent_max_interests.';
GO
