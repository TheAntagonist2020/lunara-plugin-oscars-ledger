<?php
/**
 * The scene of every Best Picture, in the order of the ceremonies. Read by AAT_Scenes.
 *
 * Each one is a frame of the finished film, not a photo from the set and not the art of a poster. All
 * were checked again by eye on December 27, 2026, in full size: a frame has the soft lines and the grain
 * of the film, and often the size of a video frame that was cut to 16:9 (1,849 or 2,844 pixels wide).
 * Of several frames, take the one with movement, scale, light or a strong color. A plain face is the last
 * choice.
 * TMDB has no sure frame of 10 films, so they show the photo that is nearest to a scene: Cimarron, Grand
 * Hotel, Cavalcade, The Great Ziegfeld, The Life of Emile Zola, Going My Way, Gentleman's Agreement,
 * Slumdog Millionaire, The King's Speech and Argo.
 *
 * IMDb ID => the path at TMDB, the width and the height, then 6 numbers. The first 5 are percent:
 *   the middle of what a tall screen shows, from the left;
 *   what a very wide screen keeps, 0 for the top and 100 for the bottom;
 *   the middle of the narrow cut that stands for the film in the strip: a face, where there is one;
 *   the middle of the cut with the strongest color, for the strip in the order of its colors;
 *   and the place of the film in that order: from 0 the ones in black and white, from 100 the ones
 *   in color, from red to violet.
 *
 * The 3 files assets/img/scenes-*.webp hold the same scenes in the same order.
 * tools/build-scenes.py makes them again after a change here.
 */

return array(
    'tt0018578' => '/kMHWmMRiDFC2AAa2t5BSgm0aslZ.jpg 1440 810 54 35 54 10 145', // Wings (1927/28)
    'tt0019729' => '/ooS6SuUiTHAIFtmRs9HsVIeM9dv.jpg 1465 824 46 65 44 44 26', // The Broadway Melody (1928/29)
    'tt0020629' => '/lZIJc6UWyCyw7mebZMEzqznQnxU.jpg 1477 831 57 45 57 57 6', // All Quiet on the Western Front (1929/30)
    'tt0021746' => '/eZQXFH6yYiTX2a6S9zrUZYSmwzm.jpg 1600 900 44 45 43 43 14', // Cimarron (1930/31)
    'tt0022958' => '/qWOtNzA2apFZrbzVoTxJ54jXUAt.jpg 2751 1547 35 30 34 34 21', // Grand Hotel (1931/32)
    'tt0023876' => '/9LQdJ807aXpZtE4JsBF62ZXpL4F.jpg 2048 1152 52 15 65 65 25', // Cavalcade (1932/33)
    'tt0025316' => '/92zIaTz95H3iEZSvDMZxfTNqrpJ.jpg 1457 820 67 55 62 62 12', // It Happened One Night (1934)
    'tt0026752' => '/cJyvRX50WnqKdKxJ3Hk21I8BEv9.jpg 1680 945 51 5 52 52 18', // Mutiny on the Bounty (1935)
    'tt0027698' => '/5dTAzi8fm8XsCiuj8n9vs0oty3H.jpg 1979 1114 52 60 52 52 19', // The Great Ziegfeld (1936)
    'tt0029146' => '/qsqFiqjdscd0j4jjI45CP9GgtfC.jpg 1997 1123 35 20 33 33 3', // The Life of Emile Zola (1937)
    'tt0030993' => '/voB2KPIBcKY8PtrAUFqV6tOtoil.jpg 1280 721 54 45 57 57 11', // You Can't Take It with You (1938)
    'tt0031381' => '/kweebK4uPGxduCHbKTn3YdK8uJH.jpg 1920 1080 55 40 48 36 127', // Gone with the Wind (1939)
    'tt0032976' => '/46p36NyMO6f25YtSqSYiwz4mKbW.jpg 1417 797 42 40 35 35 9', // Rebecca (1940)
    'tt0033729' => '/ucQESsrG63LsA5HD70aaPxEyORk.jpg 1463 823 50 40 50 50 23', // How Green Was My Valley (1941)
    'tt0035093' => '/jhgdeX0jUX03ptvuW7OMHkfzRwo.jpg 2080 1170 60 40 67 67 16', // Mrs. Miniver (1942)
    'tt0034583' => '/uerY7rHy1LxkacLbVShqJLIeDp0.jpg 3840 2160 55 45 54 54 5', // Casablanca (1943)
    'tt0036872' => '/iOwHDwJhYrUAYgibdtG35uhNhf4.jpg 1280 720 34 35 32 32 10', // Going My Way (1944)
    'tt0037884' => '/nZAH87ADcf39yYFoCYN4gzUv4Lb.jpg 1424 801 50 55 50 50 2', // The Lost Weekend (1945)
    'tt0036868' => '/aSnwizTCKy9pl3PuUTQM8MeDFB4.jpg 2048 1152 58 50 59 59 13', // The Best Years of Our Lives (1946)
    'tt0039416' => '/5Kmnn4UAGfNVWLYlsJQs98pF6MC.jpg 1920 1080 73 50 75 75 24', // Gentleman's Agreement (1947)
    'tt0040416' => '/zd82wMeXBrvQDxbKAAHP1Bjmexk.jpg 1920 1080 42 25 40 40 22', // Hamlet (1948)
    'tt0041113' => '/tYEPyM1Ln62jz2QNAVD5FPiumoV.jpg 3840 2160 52 30 52 52 20', // All the King's Men (1949)
    'tt0042192' => '/8v6sCG64TRhErdQQbzkmUqZ05X6.jpg 2528 1422 52 25 52 52 17', // All about Eve (1950)
    'tt0043278' => '/hVvW015x8cD2X0KthGovw27EpF2.jpg 1920 1080 45 20 46 40 110', // An American in Paris (1951)
    'tt0044672' => '/y22C1YyK8YXjU8LHoyA06MclOs6.jpg 1920 1080 50 30 50 56 102', // The Greatest Show on Earth (1952)
    'tt0045793' => '/zNWYIhhbfgwyScdYXG84fq010KT.jpg 2080 1170 33 50 29 29 15', // From Here to Eternity (1953)
    'tt0047296' => '/2gch7Aa2RMbvN85k3LcN68Ll0wz.jpg 1798 1012 74 25 75 75 7', // On the Waterfront (1954)
    'tt0048356' => '/koDwYen6IzKIUDBCJFMEY0040H2.jpg 1639 922 50 25 55 55 8', // Marty (1955)
    'tt0048960' => '/6oqFHELOYI7qnrqWQCT8vFbRD2a.jpg 3840 2160 28 30 18 86 122', // Around the World in 80 Days (1956)
    'tt0050212' => '/2RGy8uoJIIOsMiraYa0UxgvcID0.jpg 2612 1468 58 40 57 58 125', // The Bridge on the River Kwai (1957)
    'tt0051658' => '/i02TlH9sFLNDldKKFOR8UHux93N.jpg 3840 2160 18 35 15 52 108', // Gigi (1958)
    'tt0052618' => '/3BF0fxnLBUpfRpNTBYtknysLe7D.jpg 3840 2160 62 12 64 10 136', // Ben-Hur (1959)
    'tt0053604' => '/gxNVpK5veZERXc0t8HIlHv7Iteu.jpg 2901 1632 42 55 38 38 1', // The Apartment (1960)
    'tt0055614' => '/oa6aE010s3rySQ1oOZS2nEaqx7J.jpg 1557 876 51 55 51 48 109', // West Side Story (1961)
    'tt0056172' => '/dvpI6tpJXvYuLyWIzjHZYUU3co2.jpg 3840 2160 45 100 41 50 138', // Lawrence of Arabia (1962)
    'tt0057590' => '/qR2i3xDfIFew4qcxSCpXHmMuDgR.jpg 1600 900 52 60 48 46 141', // Tom Jones (1963)
    'tt0058385' => '/n17DWD1Jp2GeQsuzukCYHcbzkgb.jpg 2048 1152 52 20 52 10 147', // My Fair Lady (1964)
    'tt0059742' => '/jgi0v0u2ofdupfLgDHtJETYaYyP.jpg 2050 1152 55 45 55 78 154', // The Sound of Music (1965)
    'tt0060665' => '/jeYMf59DQxn2p5blurX8NABZ0Ci.jpg 3840 2160 50 40 50 36 106', // A Man for All Seasons (1966)
    'tt0061811' => '/ejn0nV314Ukcq3pgH967gimZ3xA.jpg 1849 1040 30 40 27 46 100', // In the Heat of the Night (1967)
    'tt0063385' => '/i31k11p9m8VxZ36OXdmKUjTZO68.jpg 1432 806 45 35 49 50 113', // Oliver! (1968)
    'tt0064665' => '/5fS8LIeourLL2h48yIJ6Ayitgox.jpg 3840 2160 49 30 49 10 158', // Midnight Cowboy (1969)
    'tt0066206' => '/3oa1aBgFEfm5d1fbSwafo9a4RG4.jpg 1920 1080 48 35 48 66 112', // Patton (1970)
    'tt0067116' => '/nTcJ4WhvSVYNrhk96wzxxmTGZno.jpg 2880 1620 40 30 37 10 157', // The French Connection (1971)
    'tt0068646' => '/yTEzxGgyI7s65Zfv7x7o8Zbiojr.jpg 3616 2034 43 45 44 36 161', // The Godfather (1972)
    'tt0070735' => '/potI2lYT0RL2d21dfRsx2YtHkEU.jpg 2898 1630 46 30 38 78 140', // The Sting (1973)
    'tt0071562' => '/3zC1zaBXaxPXBDJQ9rO9a8KnIFI.jpg 3840 2160 54 30 36 36 132', // The Godfather Part II (1974)
    'tt0073486' => '/x1HVWPILRd8Jyx9MdazT9Tcw6Q5.jpg 2879 1619 40 40 38 78 131', // One Flew over the Cuckoo's Nest (1975)
    'tt0075148' => '/kM02Hr9plYKvHGvKK5gDQA7zfr3.jpg 3680 2070 57 50 57 88 162', // Rocky (1976)
    'tt0075686' => '/fjI5TS0x3p8WjJLtM24X0Ad3Rmr.jpg 1849 1040 32 45 38 50 156', // Annie Hall (1977)
    'tt0077416' => '/zuiqmBjmrt5YZoiV6oCT0sNynle.jpg 2884 1620 24 45 20 40 169', // The Deer Hunter (1978)
    'tt0079417' => '/bp5spmuSz7lWWyWgF6aV3kTN8So.jpg 1903 1070 48 50 46 48 115', // Kramer vs. Kramer (1979)
    'tt0081283' => '/x678jF9g7mfcD1cDxIUl16aPP1q.jpg 1920 1080 70 35 72 56 123', // Ordinary People (1980)
    'tt0082158' => '/ffx1tIwvEin8S8X5J0X2WYZUYTp.jpg 1920 1080 43 35 43 32 163', // Chariots of Fire (1981)
    'tt0083987' => '/mWX0pGHqQCurDH3YBDgkXzUfqOH.jpg 3840 2160 59 45 57 50 170', // Gandhi (1982)
    'tt0086425' => '/4U8p63YICZ6IymoKRBzz4rNoyug.jpg 3840 2160 70 35 67 14 117', // Terms of Endearment (1983)
    'tt0086879' => '/7ZGbc6mBw4WSmJmHehag2lj9mnj.jpg 3840 2160 50 35 51 52 135', // Amadeus (1984)
    'tt0089755' => '/rkCFzSSpXjg1UgIubJklwlAJB5t.jpg 2889 1625 42 15 41 88 149', // Out of Africa (1985)
    'tt0091763' => '/hsixMwBMGuLPjuttPK6B6nMdMil.jpg 2999 1687 77 63 81 38 129', // Platoon (1986)
    'tt0093389' => '/viSQwjHmrMUBHG5Kfr2CMIRp6FW.jpg 1600 900 71 45 72 10 148', // The Last Emperor (1987)
    'tt0095953' => '/8MKmF8CJ3uDeP43eryQtX0dsybb.jpg 1920 1080 55 75 56 28 150', // Rain Man (1988)
    'tt0097239' => '/oxnPlPTIJoIUONhwk1NKV69XVR6.jpg 1920 1080 67 35 69 72 139', // Driving Miss Daisy (1989)
    'tt0099348' => '/44Ntdh1CuV83bkBRq8zOUeS3O0P.jpg 1280 720 49 30 50 57 103', // Dances With Wolves (1990)
    'tt0102926' => '/mbOx1wxMLikzwWUO9TKAcFIy6op.jpg 3840 2160 42 20 42 42 166', // The Silence of the Lambs (1991)
    'tt0105695' => '/sy9jcDQX3bPSqHDk2dlZwOkixY3.jpg 2750 1547 75 60 76 54 119', // Unforgiven (1992)
    'tt0108052' => '/gXvNfaetPlZt3PUPsBFcfZuoUFe.jpg 3200 1800 53 30 53 53 4', // Schindler's List (1993)
    'tt0109830' => '/frJouZbKcLBjg7s9Ab1aG1n3rn1.jpg 1664 936 73 10 71 42 116', // Forrest Gump (1994)
    'tt0112573' => '/1xkIXoYPAJtfUlgwKA8LgGykuEg.jpg 1920 1080 72 30 73 88 124', // Braveheart (1995)
    'tt0116209' => '/x88CxWq4WuF8KwVwyPuIb9krhyV.jpg 1447 812 64 25 62 23 114', // The English Patient (1996)
    'tt0120338' => '/AjoaBmNAmEPkAcQyhOk08u0mCcu.jpg 2880 1620 40 40 44 46 128', // Titanic (1997)
    'tt0138097' => '/2P5o1sdNd1k42o7PNdNoAy9HrWZ.jpg 3116 1753 53 30 54 60 111', // Shakespeare in Love (1998)
    'tt0169547' => '/sARGXcSdC1nbjegY6aGk0eujfRP.jpg 1673 941 55 35 61 30 107', // American Beauty (1999)
    'tt0172495' => '/11Nc1edpNxn2lpm8a2XuTVkTH8C.jpg 1458 820 54 35 53 12 120', // Gladiator (2000)
    'tt0268978' => '/12YDmBPMNctrUtsk98BYaQcpMAw.jpg 2923 1644 58 45 56 64 137', // A Beautiful Mind (2001)
    'tt0299658' => '/zXfiFz8KgB8bLcwpiLkOhIob2i0.jpg 1842 1036 26 55 28 50 105', // Chicago (2002)
    'tt0167260' => '/xrmvMRUEaNa6JE8euo06DA0tM5h.jpg 1531 861 57 18 57 88 133', // The Lord of the Rings: The Return of the King (2003)
    'tt0405159' => '/3T6xtAcb60SmyVAja6aoZAccSR6.jpg 2194 1234 70 25 32 88 152', // Million Dollar Baby (2004)
    'tt0375679' => '/z7XwuSQ1sAnBcG1mjyryIwXSlL5.jpg 1920 1080 62 10 52 52 118', // Crash (2005)
    'tt0407887' => '/5n5mguuZ32CxOMf1xQpO49yFvrY.jpg 1415 796 54 40 56 50 168', // The Departed (2006)
    'tt0477348' => '/4wvmNTekHiHLDpa5TJMnGMYKZtC.jpg 1601 900 55 70 55 86 165', // No Country for Old Men (2007)
    'tt1010048' => '/nbbLwrvHpaH1nCNKpBuUPDtJtTV.jpg 1280 720 50 15 49 50 146', // Slumdog Millionaire (2008)
    'tt0887912' => '/vfAc9pwHhAeyxq60oqSGuMSSxX8.jpg 1920 1080 50 10 44 20 155', // The Hurt Locker (2009)
    'tt1504320' => '/5eb7l7AE2yU0mvb38fR5qLNhDDH.jpg 1920 1080 55 30 61 62 126', // The King's Speech (2010)
    'tt1655442' => '/4a3GQp7pPmnih1yG5mW422AfK66.jpg 1440 810 37 3 35 35 0', // The Artist (2011)
    'tt1024648' => '/zSbF9hWkKReft9ln6w2VeWmsfi7.jpg 3840 2160 55 40 55 24 134', // Argo (2012)
    'tt2024544' => '/1HCo0A5HcPoc25higFwqUzQX3En.jpg 1422 800 48 35 41 38 130', // 12 Years a Slave (2013)
    'tt2562232' => '/6LOOcEf9rKVFqaXRqqs6Mgm8p3P.jpg 1920 1080 54 12 46 86 104', // Birdman or (The Unexpected Virtue of Ignorance) (2014)
    'tt1895587' => '/y6NmeRQ2c3b6TvnUhjrxK0Q6eja.jpg 1843 1037 46 20 45 78 151', // Spotlight (2015)
    'tt4975722' => '/mWun6eQkFq5AdhXRExBeaTQiCLa.jpg 1280 720 53 20 53 10 159', // Moonlight (2016)
    'tt5580390' => '/5NlUC6KjudSne6D8HXgKWSvEymi.jpg 3689 2076 50 60 54 86 153', // The Shape of Water (2017)
    'tt6966692' => '/3h6gGlaTUEz2xCyb9dnDEukL758.jpg 1856 1044 80 35 84 86 143', // Green Book (2018)
    'tt6751668' => '/pfHmfNcDpt1jc95HjCZAMianjh5.jpg 3072 1727 74 50 80 51 160', // Parasite (2019)
    'tt9770150' => '/lpeODnL4SKcqq6mYt2eINZVw6Ql.jpg 3600 2025 56 35 57 28 167', // Nomadland (2020)
    'tt10366460' => '/5Cnh3yiBHEjtaK5iCi6NowtYJ3c.jpg 3200 1800 56 52 57 34 142', // CODA (2021)
    'tt6710474' => '/rTT5CNgGI5y5KIyTkQkHNP2M3rE.jpg 1849 1040 49 40 49 54 101', // Everything Everywhere All at Once (2022)
    'tt15398776' => '/6sFqjcb8fMh2Xy5knrK5xhESj8s.jpg 2960 1665 72 50 73 72 121', // Oppenheimer (2023)
    'tt28607951' => '/cOHkvvJLAINL9JCBkYyzVn7Qvpw.jpg 1920 1080 66 45 51 64 164', // Anora (2024)
    'tt30144839' => '/tB8hB65NcBRIs6FbEqK24GXRY8I.jpg 1833 1031 57 8 57 70 144', // One Battle after Another (2025)
);
