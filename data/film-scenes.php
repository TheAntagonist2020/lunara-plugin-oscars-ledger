<?php
/**
 * The scene of a film for each of its races: the dress for Costume Design, the ship for Visual
 * Effects. Chosen by eye, and only frames of the film. For an acting race the scene shows the actor.
 * A race that is not here shows a frame of the film (data/film-frames.php), or else its poster.
 *
 * IMDb ID => array(race => "/path at TMDB, width in pixels")
 * A race with several nominees of one film has the ID of the person behind its name.
 */

if (!defined('ABSPATH')) {
    exit;
}

return array(
    'tt0120338' => array( // Titanic
        'best-picture' => '/86whU1jJLXDXeGwT8ENPXyKmplM.jpg 2894',
        'directing' => '/2ENBD5GwRehk8EQEPGPZo4A81kZ.jpg 3840',
        'actress-in-a-leading-role' => '/bZ72RxmlssEQhOekLqAd7ddH1ai.jpg 3840',
        'cinematography' => '/wOFY2xA3D3VHi3G6DPtrXXhPrqQ.jpg 3840',
        'film-editing' => '/6zgwB453EpYSLaTHJFpcTbvStXI.jpg 1920',
        'art-direction' => '/3fHnBQAMfZ9FGfZFpzmbdvgH1ul.jpg 1920',
        'costume-design' => '/bZ72RxmlssEQhOekLqAd7ddH1ai.jpg 3840',
        'makeup-and-hairstyling' => '/2ENBD5GwRehk8EQEPGPZo4A81kZ.jpg 3840',
        'music-original-score' => '/2v3O06smVtL8YJNj7ed9cOrvio2.jpg 1920',
        'music-original-song' => '/86whU1jJLXDXeGwT8ENPXyKmplM.jpg 2894',
        'sound-mixing' => '/gVTYVkpa32KU4tPKDVrQY8Lup47.jpg 1920',
        'sound-editing' => '/zZu82c1oDjfJbNeRsklD2I1Ih9G.jpg 1920',
        'visual-effects' => '/6MUf1aCivr1xggIYpnxPjCpU8Qr.jpg 3840',
    ),
    'tt1392190' => array( // Mad Max: Fury Road
        'best-picture' => '/r80uNXoxohX0I4J2h0wMhC8LWZ6.jpg 1920',
        'art-direction' => '/r80uNXoxohX0I4J2h0wMhC8LWZ6.jpg 1920',
        'sound-mixing' => '/3wH79ejsQwghWDL9b5VBhOPfAmp.jpg 1920',
        'sound-editing' => '/1MCpjIGbXOZEB7LeOun1Zq8Z5p0.jpg 1920',
        'film-editing' => '/r4qvNC8l7DZdyXvvEdvDObVUhGl.jpg 1920',
        'visual-effects' => '/1MCpjIGbXOZEB7LeOun1Zq8Z5p0.jpg 1920',
        'cinematography' => '/r4qvNC8l7DZdyXvvEdvDObVUhGl.jpg 1920',
        'costume-design' => '/u3GkRELxgi1ASGAMZFl9Rolw9tW.jpg 1920',
        'makeup-and-hairstyling' => '/kPEM4EA4boAWdXIZ3B3SZD2hn6g.jpg 1920',
        'directing' => '/kPEM4EA4boAWdXIZ3B3SZD2hn6g.jpg 1920',
    ),
    'tt0068646' => array( // The Godfather
        'actor-in-a-leading-role' => '/90UI4bE5aSOWBf6Awf3pYjAxcva.jpg 1920',
        'writing-adapted-screenplay' => '/yTEzxGgyI7s65Zfv7x7o8Zbiojr.jpg 3616',
        'sound-mixing' => '/c4y3FQ0cCVuhJCvJrV9a8KeBuvq.jpg 3840',
        'actor-in-a-supporting-role nm0000199' => '/qMQ9Eh5KUnl2WMJ0ddckz8ZaJUs.jpg 2334',
        'costume-design' => '/fuLX6xr7Mb4VLr5UkKVHRJbO6bn.jpg 1280',
        'directing' => '/l9gbgppADfT7pK8mtEznFCikVo.jpg 3202',
        'film-editing' => '/pagZQFDDQLKkIqDtUIwT0hZypPt.jpg 1920',
        'music-original-score' => '/5HNa3M6UEHYsc7jDtT7fISNupmj.jpg 2025',
        'best-picture' => '/yTEzxGgyI7s65Zfv7x7o8Zbiojr.jpg 3616',
    ),
    'tt0071562' => array( // The Godfather Part II
        'actor-in-a-leading-role' => '/vynPIdUrgMD6PLh6vi5U3aYOujK.jpg 1920',
        'actor-in-a-supporting-role nm0000134' => '/3zC1zaBXaxPXBDJQ9rO9a8KnIFI.jpg 3840',
        'actor-in-a-supporting-role nm0833448' => '/iLxvr6vKez0ltrPWyTKacNOh6P2.jpg 1920',
        'art-direction' => '/hJ1bFu4PHA4aWaSY28k6SSzxSCr.jpg 3616',
        'costume-design' => '/2rmXdf8H3y4KXRRQNvFd7Tr82Ah.jpg 1920',
        'directing' => '/jAioPhgvCO7ZRdernxwvwSVujVr.jpg 1280',
        'music-original-score' => '/oqXLOAafLHvyWvOchoqv31cJwEo.jpg 3616',
        'best-picture' => '/oqXLOAafLHvyWvOchoqv31cJwEo.jpg 3616',
        'writing-adapted-screenplay' => '/iLxvr6vKez0ltrPWyTKacNOh6P2.jpg 1920',
    ),
    'tt0167260' => array( // The Lord of the Rings: The Return of the King
        'art-direction' => '/5HdbXdgSle4TIlapT08fiafocm6.jpg 1920',
        'costume-design' => '/c1zcZDruzyUSuh22h8U5EiYBwyQ.jpg 1920',
        'film-editing' => '/nOeqN7g8bVBRDRrvHTnWndRCkc.jpg 1600',
        'directing' => '/tsjm3fAHA8w9EiHoU1sslA1YzqA.jpg 2861',
        'music-original-score' => '/sAn1tb2dhZDzdw8Gvv6N39mRfsu.jpg 2249',
        'writing-adapted-screenplay' => '/2XMpKyi8rOryRtwYvA9EoP4ekux.jpg 1920',
        'makeup-and-hairstyling' => '/oFGwRgmQKqmvoeyB1l9oBr61f66.jpg 2258',
        'best-picture' => '/g94sSFE5nchsRI4aOQiGCuanzDQ.jpg 1417',
        'sound-mixing' => '/g94sSFE5nchsRI4aOQiGCuanzDQ.jpg 1417',
        'visual-effects' => '/l5q8upE7rgo99gOFvRl2TOqNmrP.jpg 2249',
        'music-original-song' => '/g9JfmHgUigdPJoGBt6rupT3WIXd.jpg 2249',
    ),
    'tt15398776' => array( // Oppenheimer
        'actor-in-a-leading-role' => '/cg4dcK2WO7Ap59i0PerPizEscx9.jpg 3840',
        'actor-in-a-supporting-role' => '/c4pbozIgVTHR5qWGJ4n35TBrdXd.jpg 3840',
        'actress-in-a-supporting-role' => '/qFNFiqrwW1zOyTwslkEMAkaAKG9.jpg 3840',
        'cinematography' => '/ufo8aj4MykjciGZtxitvGOcGROC.jpg 3840',
        'costume-design' => '/mzhauFNB9PLncWUfjNS68LJFl5I.jpg 1544',
        'directing' => '/ce9r4S56O6XCTSUY2IMGZsBen6.jpg 3840',
        'film-editing' => '/x4HzCONp139e1O2osQQenusgzZS.jpg 1920',
        'makeup-and-hairstyling' => '/b4Hrl3hQHLoZUxyCS9pz7w2nmpE.jpg 1761',
        'music-original-score' => '/7WUduCynamcpbMNfUoO20Hxg7ux.jpg 3840',
        'best-picture' => '/6sFqjcb8fMh2Xy5knrK5xhESj8s.jpg 2960',
        'art-direction' => '/vq26aD9vqbvfFVCMCAszRg0Rkc8.jpg 1460',
        'sound-mixing' => '/tA16L5sUBLGvnn8UHHLEBuNBmFY.jpg 3840',
        'writing-adapted-screenplay' => '/8ohejkcQkNgkJgLn71Ws6Kd35g0.jpg 3840',
    ),
    'tt6710474' => array( // Everything Everywhere All at Once
        'actor-in-a-supporting-role' => '/mkySvCcYcqlRqvdR9HlthpBEnT1.jpg 3840',
        'actress-in-a-leading-role' => '/lI8L36rpazvNW5XG1268IDN1if7.jpg 1920',
        'actress-in-a-supporting-role nm0000130' => '/t6i7voak1JjCOeKtwn9mDUczkzY.jpg 1984',
        'actress-in-a-supporting-role nm3513533' => '/9ymJ4adEwP0Blx23Dt0XmzBHslk.jpg 1399',
        'costume-design' => '/9aWG6HCztox1jrcYw7cRYcIG914.jpg 1984',
        'directing' => '/xA5TMmcWzPLekI6loXkfR6Op7Hk.jpg 1849',
        'film-editing' => '/uNaUTddrFTCq5ffup7XQWM2T4n0.jpg 1920',
        'music-original-score' => '/6zV1AJUj0EzsJV05Ru2lfAWIn3R.jpg 3840',
        'best-picture' => '/rTT5CNgGI5y5KIyTkQkHNP2M3rE.jpg 1849',
        'writing-original-screenplay' => '/nAUpDd7iGfESDomaeAWKeNABw4I.jpg 2432',
        'music-original-song' => '/8cF3YlPk87xiS1h7sfYLGccV91i.jpg 3000',
    ),
    'tt6751668' => array( // Parasite
        'best-picture' => '/i3MEdzIk5BrfUAEqn986B1dHWoH.jpg 2848',
        'directing' => '/6LVpyYSTQdyRtJKOv8CtY4RW6us.jpg 1600',
        'film-editing' => '/jLgFsA0EpJMlz7Pw8o91kby618b.jpg 2848',
        'international-feature-film' => '/jLgFsA0EpJMlz7Pw8o91kby618b.jpg 2848',
        'art-direction' => '/dMiiX5p9PTFplTjSVWBQcCWBBvi.jpg 3840',
        'writing-original-screenplay' => '/qcVKFJsRccdWSIWc42tWBjob7z5.jpg 1416',
    ),
    'tt5580390' => array( // The Shape of Water
        'actor-in-a-supporting-role' => '/rWELQ3wazWAQ1PQ7bqxbBooeiwA.jpg 3689',
        'actress-in-a-leading-role' => '/9fIFL1vI9eljM4ZedB5set0iVvg.jpg 1920',
        'cinematography' => '/qccpdZbQpQo3VZlL4S1I9qlpLVC.jpg 1601',
        'costume-design' => '/tzUP1wNKYLLyHjUMScFJjrSjGfO.jpg 2048',
        'directing' => '/5yGgVqsk3v44jfGVuFWIDxOExIF.jpg 2300',
        'film-editing' => '/kvAWCKAX490o155U3DWbLMZa6ao.jpg 2448',
        'music-original-score' => '/82CVGkxgTZGX6WoCsXsAwNE2g6Y.jpg 1920',
        'best-picture' => '/5NlUC6KjudSne6D8HXgKWSvEymi.jpg 3689',
        'art-direction' => '/5NlUC6KjudSne6D8HXgKWSvEymi.jpg 3689',
        'sound-editing' => '/a6SQkuCMckAJ71nE1hZyrva72jR.jpg 3434',
        'sound-mixing' => '/vPb0J3QE3E5DuQMzodxHaPBf2JV.jpg 1280',
        'writing-original-screenplay' => '/7qIkKTtFPM4OetC9rPfe1xNTwDR.jpg 3689',
    ),
    'tt1517268' => array( // Barbie
        'actor-in-a-supporting-role' => '/3N5QNUqS76GFYNoEayfkkJyAyTN.jpg 3840',
        'costume-design' => '/thIw3rRpFi4p8UPOmmp0ZKGO7wF.jpg 1336',
        'music-original-song nm8483808' => '/4806moKxI5hCKmQz8TcQC0Hczfb.jpg 2560',
        'music-original-song nm1053148' => '/gGOimzFLWTv0Qm8dFXcp6EB0vUL.jpg 3840',
        'best-picture' => '/wydl2JM3KoMUVVIE8ljDs6vEvKP.jpg 3840',
        'art-direction' => '/tTfnd2VrlaZJSBD9HUbtSF3CqPJ.jpg 3680',
        'writing-adapted-screenplay' => '/fRyYKQdsXIjw26MendWxpWmvnBs.jpg 3680',
    ),
    'tt0076759' => array( // Star Wars
        'best-picture' => '/2cHNcPhgsDfVFn9qaoflUa8MSvp.jpg 2844',
        'directing' => '/8UoxZporntqnn6EBL7lcwW3Ertr.jpg 2844',
        'art-direction' => '/51nwO593cLtAXGVlI8gh1nlhc0J.jpg 1280',
        'costume-design' => '/mrGSYmtWK5tRs6PEAHmzJla7mDp.jpg 2844',
        'film-editing' => '/9kPhnMqYQ1RDwf58KAtzTJJ7SK7.jpg 1280',
        'music-original-score' => '/4qCqAdHcNKeAHcK8tJ8wNJZa9cx.jpg 2048',
        'sound-mixing' => '/lEdi0G19AX4tTRZhx1JYRzgOJeD.jpg 2844',
        'visual-effects' => '/9TMfYzGnA271zb4Ui1EMrtrWt4j.jpg 1366',
        'writing-original-screenplay' => '/i3ViiPgrlt3DbaxrwZLTS3iVecj.jpg 1455',
        'special-achievement-award' => '/51nwO593cLtAXGVlI8gh1nlhc0J.jpg 1280',
    ),
    'tt0071315' => array( // Chinatown
        'actor-in-a-leading-role' => '/2qP3Yku5JyJsGLujXSyhJg54nKL.jpg 1920',
        'actress-in-a-leading-role' => '/we7vCT9Evgjenh3Cx98noLSFu44.jpg 1439',
        'art-direction' => '/wdkNLfOpkAdGxl7Me8UbLIWaDr3.jpg 3840',
        'cinematography' => '/hK57RhJxs2wqPerepW8zcAM63fk.jpg 1920',
        'costume-design' => '/hR5z9snfaHY5D95vQFLNhvM4WSO.jpg 1435',
        'directing' => '/eKdRA87j3rrKG58jk9ZRg85LHzq.jpg 3840',
        'film-editing' => '/1zZYpk3d2dgql9AD3KSw7QKPEnY.jpg 1450',
        'music-original-score' => '/ibAetoSaPJ5Ur8zPTahGvR99zf9.jpg 1434',
        'sound-mixing' => '/jloYgLLoQ4AqGVy5iRSn0AimqXL.jpg 1349',
        'writing-original-screenplay' => '/hR5z9snfaHY5D95vQFLNhvM4WSO.jpg 1435',
    ),
    'tt0034583' => array( // Casablanca
        'actor-in-a-leading-role' => '/zVR2ajVzJttcFLHUlc7al9QAdm1.jpg 3840',
        'actor-in-a-supporting-role' => '/dyGKdOcNA2VHIhuyemdYnm0sgbC.jpg 3840',
        'cinematography-black-and-white' => '/xMy0jCOIp9pHeIaH0WyCHWaDlwQ.jpg 2960',
        'directing' => '/nofgnhCPPcBoBAoGidwlojzjaZl.jpg 1280',
        'film-editing' => '/oZnRe5ptFCM0LYhW2KghuNlh9qY.jpg 3840',
        'music-original-score' => '/dGb4h96D7ct4clkoU4W7Hd2AsWJ.jpg 2224',
        'best-picture' => '/zVR2ajVzJttcFLHUlc7al9QAdm1.jpg 3840',
        'writing-adapted-screenplay' => '/zVR2ajVzJttcFLHUlc7al9QAdm1.jpg 3840',
    ),
    'tt0947798' => array( // Black Swan
        'actress-in-a-leading-role' => '/tdjIlXbIaTjZt29qVP6JlIfhuYz.jpg 1423',
        'cinematography' => '/kCJSxZBJoqDJTApLWOOsxH5aMrj.jpg 1423',
        'directing' => '/nxeNTXkVegD96zVajH9ov5ReKon.jpg 1422',
        'film-editing' => '/9lKDyylVr6sCzWsjYrAfx4HHvz9.jpg 2360',
        'best-picture' => '/nkddSGbXXre3YyCQJCDAaDm17UF.jpg 1422',
    ),
    'tt4975722' => array( // Moonlight
        'actor-in-a-supporting-role' => '/vdHfwJ6OE9GRbC4kWQamjwm9K22.jpg 1316',
        'actress-in-a-supporting-role' => '/v0qkC1c06zg2XsBmOb1S90JNiLg.jpg 2866',
        'cinematography' => '/kTKsG3Wl1ddA3eclw9HH7LS2h3v.jpg 3840',
        'directing' => '/mWun6eQkFq5AdhXRExBeaTQiCLa.jpg 1280',
        'film-editing' => '/5BW5Y3frXWfSosFZaMuyVT6aEIL.jpg 1280',
        'music-original-score' => '/l3TBpTTM13gafeZI6cefpvn2Vmc.jpg 2048',
        'best-picture' => '/mYxRcbakn9L7gGyoZCtRzjbKsff.jpg 3840',
        'writing-adapted-screenplay' => '/o2CorwnSw9aVEhKARZ49JkL3kYN.jpg 1437',
    ),
    'tt0110912' => array( // Pulp Fiction
        'actor-in-a-leading-role' => '/u68kjtFhoulKVdcYVHUzBai9TTY.jpg 2880',
        'actor-in-a-supporting-role' => '/tfaY1QVIhkr4ft1eUk1UP2ZdfCC.jpg 2880',
        'writing-original-screenplay' => '/tfaY1QVIhkr4ft1eUk1UP2ZdfCC.jpg 2880',
    ),
    'tt1160419' => array( // Dune
        'cinematography' => '/8rNc0WvivqLXirTLJFGw9QYuvYf.jpg 3840',
        'costume-design' => '/iTqeh536D9p7dtKbP4QQ2OYlIp.jpg 1451',
        'film-editing' => '/qqNF63p3EWZhVy22aWNMW7ux6SP.jpg 1422',
        'makeup-and-hairstyling' => '/iLrSIegbILXehiE4dOTJtWXFF8j.jpg 1430',
        'music-original-score' => '/lXsJn5wUAMJj2I2OwA8F0VlJFfv.jpg 2857',
        'best-picture' => '/iAt5Ok9EfhTkDl1LKEWYhOoEu5P.jpg 1451',
        'art-direction' => '/xS0g3s4blsiPmtpjjb7chFjI1ip.jpg 3840',
        'sound-mixing' => '/lqf348AOe6CbocwtEgFWxj4DEVD.jpg 3840',
        'visual-effects' => '/iVnPBDtsZmrwY0R38H1aLsXKXZ7.jpg 2857',
        'writing-adapted-screenplay' => '/iLrSIegbILXehiE4dOTJtWXFF8j.jpg 1430',
    ),
    'tt14230458' => array( // Poor Things
        'actor-in-a-supporting-role' => '/uYvSmj29G8pdXE6kcb9cYQqLVaW.jpg 1920',
        'actress-in-a-leading-role' => '/zBhbjPHVMoV8NEeFdyuC35EeEhp.jpg 3576',
        'cinematography' => '/8jzHZjLTXkOTVNO6XeDdHRFRIrh.jpg 3840',
        'costume-design' => '/zCrUFSJKYLtQDpaAIdbNQ50FUpZ.jpg 3840',
        'directing' => '/h0oBqUpax591vOacpBsDJ8cynjk.jpg 3840',
        'film-editing' => '/ndvBWbUTbqixXNncSqGkEPUDZg0.jpg 1785',
        'makeup-and-hairstyling' => '/51Y6sC7CBXG3OEmoFnYCUuypfJi.jpg 3840',
        'music-original-score' => '/yZlxnEukybWX6dVPihMbC0sMW8z.jpg 1920',
        'best-picture' => '/tJRQYymyTz71yHzb9qQQihRy4TB.jpg 1920',
        'art-direction' => '/h0oBqUpax591vOacpBsDJ8cynjk.jpg 3840',
        'writing-adapted-screenplay' => '/5k8XX0FtZYhnCU6M0YhJ3ooXoj6.jpg 1920',
    ),
    'tt30144839' => array( // One Battle after Another
        'actor-in-a-leading-role' => '/zWX8yZ4oT31HUvFs85EQBLMswZt.jpg 3840',
        'actor-in-a-supporting-role nm0001125' => '/bU9BygmtyG0MQiDWrMBcTv5fT9I.jpg 3019',
        'casting' => '/16WvzHFfuJnzUBtU3LYlQ3NoV7G.jpg 3840',
        'cinematography' => '/mD3wN9w8sOVeDwF4bNs2rDFzD8f.jpg 3840',
        'directing' => '/gre7gyocZSuwd7M51CGlqsJqBmB.jpg 3840',
        'film-editing' => '/si68lkhkMfIospVeLEBtl7HWKDh.jpg 3840',
        'music-original-score' => '/dLNVkz6r0alEGHXtuOIngXBckkg.jpg 3840',
        'best-picture' => '/hwSNOOACfmHQNVoTOVTY1JKt00V.jpg 3840',
        'art-direction' => '/u6YuMN6kF0vwz6yWHoqfdZRZ15c.jpg 3840',
        'sound-mixing' => '/6WcAQnoL6DQ9K912V90RpWNpQgU.jpg 3840',
        'writing-adapted-screenplay' => '/ixM7voyNcE673E3nV2ocHN1oinA.jpg 3840',
        'actor-in-a-supporting-role nm0000576' => '/nVnOEIcPbRm0IBFdxpQWu02zM7S.jpg 1366',
    ),
    'tt28607951' => array( // Anora
        'actress-in-a-leading-role' => '/xsXkSCWAdueJDAb8kcRf5ZsSLoP.jpg 1422',
        'directing' => '/oZzFRRzuQS0FmSWSbwEvdAkcRBh.jpg 3000',
        'film-editing' => '/4YN6AfYIKyfZ1aB0cYEWROv76nU.jpg 3840',
        'best-picture' => '/cOHkvvJLAINL9JCBkYyzVn7Qvpw.jpg 1920',
        'writing-original-screenplay' => '/cOHkvvJLAINL9JCBkYyzVn7Qvpw.jpg 1920',
    ),
    'tt0469494' => array( // There Will Be Blood
        'actor-in-a-leading-role' => '/vftCvkrJ607zZF6H2nUUeCIAEqN.jpg 2699',
        'cinematography' => '/3syvlYWPraU0w0AlAleMH90nKQe.jpg 1786',
        'directing' => '/34drX01PoBNgIBKXGLLwLbbbwhy.jpg 3840',
        'film-editing' => '/3syvlYWPraU0w0AlAleMH90nKQe.jpg 1786',
        'sound-editing' => '/vftCvkrJ607zZF6H2nUUeCIAEqN.jpg 2699',
    ),
    'tt0477348' => array( // No Country for Old Men
        'actor-in-a-supporting-role' => '/pr0RZ0s5PyHGMLZ34xNiO7F2UID.jpg 3840',
        'cinematography' => '/p1nCfonnFIOcqbquh3HIHg3Psup.jpg 3840',
        'directing' => '/h2cNRCNIAspdC97nS5PgQVL2jUJ.jpg 1333',
        'film-editing' => '/sGYqpLXCpqM0ryI5GX3MQVhKBiI.jpg 1920',
        'best-picture' => '/uJlh7MAToLNA2eoTmk2yem0e81l.jpg 1448',
        'sound-editing' => '/5aonpKtLpE8AGNZuBaPinaqYWMN.jpg 1446',
        'sound-mixing' => '/i3QKzpkpdAh4G0vRXFUJaMrR1sv.jpg 3840',
        'writing-adapted-screenplay' => '/uC9205u3ViE7UG7GIHbZ0YCF4cB.jpg 1426',
    ),
    'tt0468569' => array( // The Dark Knight
        'actor-in-a-supporting-role' => '/sOdsXi872R0MurSif6aqnpfSHfM.jpg 3840',
        'art-direction' => '/qMMFVtvV0ESEZUxHpnoZgDERAI5.jpg 3840',
        'cinematography' => '/1HBXEG2aEy7mRJ1Wd5SdRlSK9ZY.jpg 3840',
        'film-editing' => '/8Ub0CBzl1p0FuVaJH3whUurWi52.jpg 1920',
        'makeup-and-hairstyling' => '/MrcrBJVmjledZEDkagLTFcG0tR.jpg 1423',
        'sound-editing' => '/MrcrBJVmjledZEDkagLTFcG0tR.jpg 1423',
        'sound-mixing' => '/qIrz8ISzzMIeeJ712XSsX6jtUBM.jpg 1920',
        'visual-effects' => '/hRnd4guLRRac1LZrP0FkRXXYRRb.jpg 1406',
    ),
    'tt1375666' => array( // Inception
        'visual-effects' => '/ztZ4vw151mw04Bg6rqJLQGBAmvn.jpg 1920',
        'cinematography' => '/c2G8CLSH2XRhuuXnnUMssvhCB62.jpg 1422',
        'art-direction' => '/blneRM7a41eVEo8qzu3U6LJHqFv.jpg 1312',
        'best-picture' => '/2HmLvOvu1rhfxK50WfJ4jFKy9zQ.jpg 3840',
        'music-original-score' => '/ugfU1IWGfPPsmc0v3cpDlvuJ3vk.jpg 1280',
        'sound-editing' => '/bnvCKhqswKrmoCav9TKcag9ECdi.jpg 1280',
        'sound-mixing' => '/i7CsYZtB0iK9Td1Ub4EQoCZ3ZP5.jpg 1422',
        'writing-original-screenplay' => '/9vXCbwKnvnfarmm10OqlvC3SIoA.jpg 2844',
    ),
    'tt0454876' => array( // Life of Pi
        'cinematography' => '/sPFUMw0sEfXsUuKmmFQyaBrA5jB.jpg 1920',
        'directing' => '/2XOtze57fd6iABKkfs4g909nZfK.jpg 1845',
        'film-editing' => '/a7USwwwJUI0GchvHYqs4mZQPiHJ.jpg 1836',
        'music-original-score' => '/t2vwMZguqaFLbBEYGGlSGz1E53q.jpg 1845',
        'music-original-song' => '/z0hKJoEru2Mb587xPPgTKtcKgnS.jpg 1918',
        'best-picture' => '/7cxYxqA0uLyPnMdZDK6hJoydzIt.jpg 1842',
        'art-direction' => '/fOZqFYAMPj0nJdDItkWbx1ZuhOD.jpg 3840',
        'sound-editing' => '/2XOtze57fd6iABKkfs4g909nZfK.jpg 1845',
        'sound-mixing' => '/3ZU5gFShOaKCwuYxZsxwfdqpE0H.jpg 1280',
        'visual-effects' => '/xYsUqIer3fQhw5iF9FjKmLwDaG3.jpg 3840',
        'writing-adapted-screenplay' => '/7xSyjQAswv4zTt9hCq5CyZn4oRT.jpg 1842',
    ),
    'tt0388795' => array( // Brokeback Mountain
        'actor-in-a-leading-role' => '/slXFyQ3Qi3cSag06zUYa5oGBD2X.jpg 3691',
        'actor-in-a-supporting-role' => '/cJPyjwbTnCUeHipw94fTHgHSF2p.jpg 3690',
        'actress-in-a-supporting-role' => '/kd4GcFkKEVJ5g37337RRM6XanGX.jpg 3691',
        'directing' => '/slXFyQ3Qi3cSag06zUYa5oGBD2X.jpg 3691',
        'music-original-score' => '/8y5yQvDXniISyODTFRpWWELxbnE.jpg 3690',
        'best-picture' => '/5LoTHSPLQwhzhi1kNN3ayrNrqvP.jpg 3690',
        'writing-adapted-screenplay' => '/iGkuwqbXUC7km0xEWoXrgPogmtM.jpg 3691',
    ),
    'tt0078788' => array( // Apocalypse Now
        'actor-in-a-supporting-role' => '/A3gkjQi95whWJS04puGT6lIyPOM.jpg 2844',
        'art-direction' => '/gbAUNuA7nKJtmwkKJJClOYNCD3g.jpg 2844',
        'cinematography' => '/1wLx5AaCo4v8czLkLwwZEWSd9Hk.jpg 2844',
        'directing' => '/8viWxsL4lwmQZB8QHOCHwMvBGXd.jpg 2844',
        'film-editing' => '/vojJ9rfLDCNx7CBxToMU7xvFmET.jpg 3840',
        'best-picture' => '/9Qs9oyn4iE8QtQjGZ0Hp2WyYNXT.jpg 2844',
        'sound-mixing' => '/8viWxsL4lwmQZB8QHOCHwMvBGXd.jpg 2844',
        'writing-adapted-screenplay' => '/34jbP6aDFiLG23kkORWVgjDy5Vs.jpg 1500',
    ),
    'tt0190332' => array( // Crouching Tiger, Hidden Dragon
        'best-picture' => '/f85xUiFtjCvgG69TGIQHdHOQTAr.jpg 1920',
        'film-editing' => '/zBQraVKWX999d5WtheFMrOsbTpW.jpg 1920',
        'directing' => '/dlF51z7zWyyPqmmovKfUupdyups.jpg 1920',
        'cinematography' => '/sQyENWvsNHDxyiUUWaAAs0nXejx.jpg 1920',
        'costume-design' => '/ywvsXnRhMolVrcnwMxX2wWoIhUw.jpg 2560',
        'art-direction' => '/zWWy3iFAHyIEmvEDTQeQitu4DfB.jpg 3840',
        'international-feature-film' => '/dlF51z7zWyyPqmmovKfUupdyups.jpg 1920',
        'music-original-score' => '/wkaqMkuQZSFU945tPsBwlZ0y6iA.jpg 1920',
        'music-original-song' => '/7dqbRUmNko4AK7NXCZ5iA2MAyX1.jpg 1920',
        'writing-adapted-screenplay' => '/erKL1ibFGYbhFFvxWuhogUV6k0e.jpg 1920',
    ),
    'tt0031381' => array( // Gone with the Wind
        'actor-in-a-leading-role' => '/x4UvFi2OKfLCAKxwBsmZyQM8f7g.jpg 1468',
        'actress-in-a-leading-role' => '/1EtBZUd7jMeGh4EGG2T0CSBJ3uM.jpg 1469',
        'actress-in-a-supporting-role nm0567408' => '/a9RwWGtyI2JvnBr1FWtXOJpen4R.jpg 1480',
        'art-direction' => '/lYyDoiZDjplagHtd9GVYJ554J6R.jpg 1472',
        'cinematography-color' => '/ltwtuAVIMvtdLKeWcoHRVIes2FV.jpg 1480',
        'directing' => '/wscVEWexx1vc7BdS2LLBmM36JCL.jpg 1461',
        'film-editing' => '/bzFgVLX19yqw2mMxixe1HRO2D9R.jpg 1280',
        'music-original-score' => '/wxc924GfzrC2nKQso9jRaqw60no.jpg 1466',
        'best-picture' => '/kweebK4uPGxduCHbKTn3YdK8uJH.jpg 1920',
        'sound-recording' => '/vOBLGJK3r4qxw9ntEDW5HaeGgQ.jpg 1469',
        'visual-effects' => '/cf5jJSTFhS0vw7EBKf1tZ4xOwa3.jpg 1469',
        'writing-adapted-screenplay' => '/i5zfhCuMqk4BzXWeSkoZuLT1UQR.jpg 1471',
        'special-award' => '/kIclHyN1xytcRlVP8fi4miDB44B.jpg 1462',
    ),
    'tt0042192' => array( // All about Eve
        'actor-in-a-supporting-role' => '/1tqLoE6AAUy7QNCDydo1wNrsPoZ.jpg 1457',
        'actress-in-a-supporting-role nm0728812' => '/8v6sCG64TRhErdQQbzkmUqZ05X6.jpg 2528',
        'costume-design-black-and-white' => '/vFKKolx7WKGbBB4wlP6on9Hhkup.jpg 1480',
        'directing' => '/pTeSZVMctYtnaMunz3rd3Hv3x31.jpg 1457',
        'music-original-score' => '/8v6sCG64TRhErdQQbzkmUqZ05X6.jpg 2528',
        'best-picture' => '/8v6sCG64TRhErdQQbzkmUqZ05X6.jpg 2528',
        'sound-recording' => '/8v6sCG64TRhErdQQbzkmUqZ05X6.jpg 2528',
        'writing-adapted-screenplay' => '/pTeSZVMctYtnaMunz3rd3Hv3x31.jpg 1457',
    ),
    'tt0052618' => array( // Ben-Hur
        'best-picture' => '/uHRb1OyVTAhJp9BAIyoNWREYKH4.jpg 1422',
        'art-direction-color' => '/wGUzD2RbhquN8mfD0tjJqDQbOy9.jpg 1426',
        'sound-mixing' => '/mWKM7EXc7W0ooUSt3RJhxoexJr7.jpg 1280',
        'directing' => '/vO9qpRHQsKPe5XMMOTXXaidiLju.jpg 3840',
        'visual-effects' => '/uHRb1OyVTAhJp9BAIyoNWREYKH4.jpg 1422',
        'cinematography-color' => '/jm0kXuTmpmoEhtXsm1aBq8dxdbT.jpg 1280',
        'costume-design-color' => '/z5SqnicqH6KhnOoAp8yZvVBFyIn.jpg 2465',
        'film-editing' => '/jLwDGaKl9TVpKFazbwYOFT7TDpS.jpg 1280',
        'music-original-score' => '/cONqtpZz3wzpzbGnNoZUOnhr2YT.jpg 1280',
        'writing-adapted-screenplay' => '/9IUuQckMb8UeQOxOiqCubccdGJi.jpg 1280',
        'actor-in-a-leading-role' => '/A5vdCW40ap8H5AxXVqjUvd0FziH.jpg 1387',
        'actor-in-a-supporting-role' => '/pDS7TlqIsJn4pvFcD3b8gmRvaSs.jpg 1426',
    ),
    'tt0032138' => array( // The Wizard of Oz
        'art-direction' => '/xatnantVQ0QpLCff7psf0aYCh2C.jpg 1920',
        'music-original-song' => '/nRsr98MFztBGm532hCVMGXV6qOp.jpg 1920',
        'music-original-score' => '/adTKRJF1MkPS1OkrPCRkU7YpmDd.jpg 1920',
        'visual-effects' => '/wIBYA15ovbGRuao8hoTIAIqHiqH.jpg 1920',
    ),
    'tt0056172' => array( // Lawrence of Arabia
        'actor-in-a-leading-role' => '/iLtZsAaRI13Umj0kSwHg4cjAR2k.jpg 3104',
        'actor-in-a-supporting-role' => '/bOXFnPYB4S74PrRzRTW5EXdN39t.jpg 2333',
        'art-direction-color' => '/usy8wqbaIXaPOzrJq82t1BFQD2f.jpg 3840',
        'cinematography-color' => '/jwvd9xQVycjr2ZgGkYlMqQwm411.jpg 1920',
        'directing' => '/l9GSo5ko14kIVw6FtOUps9MciAy.jpg 3104',
        'film-editing' => '/e6a45UbrpAPBeI9DBRt1Bv57RFO.jpg 3840',
        'music-original-score' => '/s6RIPNsZocZu1Yn7kAhIh3cgR9w.jpg 3840',
        'best-picture' => '/dvpI6tpJXvYuLyWIzjHZYUU3co2.jpg 3840',
        'sound-mixing' => '/cDK9FFO3tm3SAav8qNut5Jw6iCf.jpg 1413',
        'writing-adapted-screenplay' => '/3ibkZMx4wxTkESXrgrFer51nyoZ.jpg 3104',
    ),
    'tt0082971' => array( // Raiders of the Lost Ark
        'art-direction' => '/zcP8MkXFAkdcsDTRgmjQmI6blvB.jpg 3840',
        'directing' => '/odblUdMERDmhQ4ei9Ja8tRZ4br6.jpg 2880',
        'film-editing' => '/5SoiIn30yLUXIHRkuTOx05PqSQP.jpg 1451',
        'music-original-score' => '/4D2Br6NBmHqRAau4Fv9KDIcDp0z.jpg 1920',
        'best-picture' => '/hrnaganT7il2P8DzhCNlFSSZopU.jpg 3840',
        'sound-mixing' => '/gpQyXHPN6NDRzxGZiMv0xrNYbIr.jpg 1920',
        'cinematography' => '/eFTyrhoLUQinahhKu36r1HI49Xr.jpg 1920',
        'visual-effects' => '/jOGAV1ETVp0XGDRXWvy7Hc7txwy.jpg 3840',
        'special-achievement-award-sound-effects-editing' => '/buwzWhDaIH8VRYtj0wiFp9JTNnj.jpg 2901',
    ),
    'tt0109830' => array( // Forrest Gump
        'best-picture' => '/frJouZbKcLBjg7s9Ab1aG1n3rn1.jpg 1664',
        'actor-in-a-leading-role' => '/9egYftru2LPkfKKFzcO2EWJxgou.jpg 1920',
        'actor-in-a-supporting-role' => '/94hiIZKlk4epQymbCAkE7J39G7C.jpg 1920',
        'cinematography' => '/xNmo08DQ4rlY9EZtKe8jOJyE0X3.jpg 1593',
        'directing' => '/jUioFMrxQ1LIeYRkad8XptLNH00.jpg 1440',
        'film-editing' => '/mwTgtUQER0lrFgT6drCF2lvck5V.jpg 1642',
        'makeup-and-hairstyling' => '/mySbgQxigsO5liKI6razlkRoVRb.jpg 1453',
        'music-original-score' => '/vZonjM1KzVEKAC3n2nkx71t9YOK.jpg 1642',
        'sound-mixing' => '/4WiajnOvaJZPDJT4HfngM71qgwS.jpg 1920',
        'writing-adapted-screenplay' => '/jUioFMrxQ1LIeYRkad8XptLNH00.jpg 1440',
    ),
    'tt0120815' => array( // Saving Private Ryan
        'actor-in-a-leading-role' => '/jo75BQi7iIogZASnXNkMVQy2ye1.jpg 1920',
        'cinematography' => '/pvsJQ4bstJ5k1PbWTHqEHXGMpLP.jpg 1280',
        'directing' => '/q8a7vGDNCvFYaj2K7hCCMhxCRo5.jpg 1920',
        'film-editing' => '/qnRT09nZAkTWirnDt5l8sIabUot.jpg 1920',
        'sound-mixing' => '/dJkZyYpYWo0AkLMi9SiUwIixCKd.jpg 1846',
        'sound-editing' => '/A1wGcqR2AdGmRq65ASxaJDksHpP.jpg 1920',
        'writing-original-screenplay' => '/yhrewSJhDFuQjWwlXnStWKNREaS.jpg 1920',
    ),
    'tt1312221' => array( // Frankenstein
        'actor-in-a-supporting-role' => '/kIKdcLOYVKLPAbiKgRdkfUZxHLv.jpg 3541',
        'cinematography' => '/bKVuAmaM8nblJepSdpmEzjSWjNG.jpg 3840',
        'costume-design' => '/mdo6jZwLCL3l7gPNVWbJbeLzLwk.jpg 1435',
        'makeup-and-hairstyling' => '/4n4FaPi2lYv6wwAxhHMMGj2iwk8.jpg 1950',
        'music-original-score' => '/g65TREhg7aQgqykzRR2gTLPBqpa.jpg 3840',
        'best-picture' => '/dMB7H660t8qfVwEycpPb9dx9ska.jpg 3840',
        'art-direction' => '/hpXBJxLD2SEf8l2CspmSeiHrBKX.jpg 3840',
        'sound-mixing' => '/pFruOzBdL0kuM3lmtQH28l7WAo5.jpg 2511',
        'writing-adapted-screenplay' => '/kcsPMA6BZ2uhUxzuMOpLIgYqkm8.jpg 2812',
    ),
    'tt1262426' => array( // Wicked
        'actress-in-a-leading-role' => '/uDjYG4ODYetiNuRaopvLvRq0RuO.jpg 3840',
        'costume-design' => '/MhHim54g6yg7rE2I4NG7FlxJIX.jpg 2280',
        'film-editing' => '/MhHim54g6yg7rE2I4NG7FlxJIX.jpg 2280',
        'makeup-and-hairstyling' => '/3M5USne9t9XKMmb4nJ7SfcAYh6X.jpg 3840',
        'music-original-score' => '/bWyMiP7Fa1gxIenzrfZzc0yliWr.jpg 2286',
        'best-picture' => '/kvzaAYMVjVkuNcMNg5ECOlgQXJc.jpg 3840',
        'art-direction' => '/6gzvOvakAVwfti9TfGiwrO0wCFr.jpg 2840',
        'sound-mixing' => '/6gzvOvakAVwfti9TfGiwrO0wCFr.jpg 2840',
        'visual-effects' => '/k4xavRmJUzf3M2LRDxhlPq8R6zy.jpg 3840',
    ),
    'tt0499549' => array( // Avatar
        'art-direction' => '/xMMrBziwJqrgjerqpNeQvwuwiUp.jpg 3840',
        'cinematography' => '/bhdqWOXsDSNGTokJiTGCSr98XIC.jpg 3840',
        'directing' => '/Yc9q6QuWrMp9nuDm5R8ExNqbEq.jpg 3840',
        'film-editing' => '/yvgZcsjoPOEa1Zi2QmflHN7vWC1.jpg 1920',
        'music-original-score' => '/xg8QMKgG0NgAIVJQZD4X2scenxu.jpg 1920',
        'best-picture' => '/qiPxIKg1vZhdRLNnja1PivHUpBL.jpg 3840',
        'sound-editing' => '/1cWsarfcxdcJZd3Hfp5CWorkb2b.jpg 3838',
        'sound-mixing' => '/v4AJJzkNNuNtNzzcWpLzb5nQKQ5.jpg 3838',
        'visual-effects' => '/9aOHPhg7ezyOoXQiMyg5lUD0OBA.jpg 1920',
    ),
    'tt5537002' => array( // Killers of the Flower Moon
        'actor-in-a-supporting-role' => '/j2XCtYco3v3RzHlPtV20UjkqDui.jpg 1422',
        'actress-in-a-leading-role' => '/uq3VUHVGTTNHqsGmnmESl3deXUy.jpg 1920',
        'cinematography' => '/oAQQpkzOew0LcgDZoMzOrkBRUTt.jpg 2858',
        'costume-design' => '/4eY7N9hUCLvVvRzjrpJFL5vlyQu.jpg 2856',
        'directing' => '/cBRwIvwLMVguREiO63f3GwBXKgH.jpg 1422',
        'film-editing' => '/3frZgrHAH7Jw6yUUUgs6kBYnTB4.jpg 1422',
        'music-original-score' => '/g1pMjdlzFQR7qw4obAtS0eO4ogi.jpg 1422',
        'music-original-song' => '/pcXSXlAUbn285fZ9q3m2RqWjeBc.jpg 1422',
        'best-picture' => '/l9Djnaa3e0VCwstL9XzoVqxtQDz.jpg 1422',
        'art-direction' => '/9cLyWyd5mCThLLsYF2qjEKurLAf.jpg 1422',
    ),
    'tt1856101' => array( // Blade Runner 2049
        'cinematography' => '/ilRyazdMJwN05exqhwK4tMKBYZs.jpg 2047',
        'art-direction' => '/4VxP8c0zAJK6PJi5VuZl5lMIhff.jpg 1920',
        'sound-editing' => '/7HpLtXp5ElJlza12sqB9INV64os.jpg 1920',
        'sound-mixing' => '/bfdMaY3aCJd8wOR5AhmDsBfmwKt.jpg 1920',
        'visual-effects' => '/gNdLJU9TxrpGx4dkZidjys3fyy0.jpg 3840',
    ),
    'tt0458352' => array( // The Devil Wears Prada
        'actress-in-a-leading-role' => '/1J9pj4uMCcd2SoBJqhHYn8ESc68.jpg 2080',
        'costume-design' => '/ocY117pqD0xrizR6WmOCWJrt3J6.jpg 2000',
    ),
    'tt0079417' => array( // Kramer vs. Kramer
        'actor-in-a-leading-role' => '/5GjtMN7vqAdkwNP6Zbth9l2OhnE.jpg 1920',
        'actor-in-a-supporting-role' => '/fY1as6qwepvCf4FglyjjSSc4Q9X.jpg 1903',
        'actress-in-a-supporting-role nm0000658' => '/pkpMXYBi32NdT698bhdxSI4xrM9.jpg 1902',
        'cinematography' => '/uczubse0h11wjQpcjJkFEgnPTZ7.jpg 1902',
        'directing' => '/bp5spmuSz7lWWyWgF6aV3kTN8So.jpg 1903',
        'film-editing' => '/wHjrDghUwF9t8MdSWTPYr18FMtz.jpg 1903',
        'best-picture' => '/bp5spmuSz7lWWyWgF6aV3kTN8So.jpg 1903',
        'writing-adapted-screenplay' => '/87qhbkANXYT4nfDh4Yv3J7ndXjF.jpg 1902',
    ),
    'tt0089755' => array( // Out of Africa
        'actress-in-a-leading-role' => '/aTuxzIBynnj9hQbH0LAmuHUwDWG.jpg 2360',
        'art-direction' => '/qVDfkp087KjpOHfJ2VoSZuWFqvr.jpg 2360',
        'cinematography' => '/kKh78qne0589gjbSinoeqXfQ5hz.jpg 2360',
        'costume-design' => '/z9o5Q4M2IIEEpnX0ooH9wnNNPDL.jpg 2360',
        'directing' => '/96SHD3KeyaX81xguZsTJoJbETpy.jpg 2360',
        'film-editing' => '/ces6GusPzikZ9umfOOgUbLNeW4E.jpg 2360',
        'music-original-score' => '/bhSYsBnIVWQ6sNQDPJ6OWvPzsQ4.jpg 2360',
        'best-picture' => '/96SHD3KeyaX81xguZsTJoJbETpy.jpg 2360',
        'sound-mixing' => '/8M0HvPrRSySxSWy5bvbzW7DMr9n.jpg 2360',
        'writing-adapted-screenplay' => '/gfJUKMX6LYDfb5ZFqWAmPOWQJ1k.jpg 2360',
    ),
    'tt0059742' => array( // The Sound of Music
        'actress-in-a-leading-role' => '/xAY2bzrNGavHI7YpiKZROnZVAfR.jpg 1280',
        'art-direction-color' => '/nugqIyvU8IxHBTrLuiRYYu9TYXQ.jpg 1544',
        'cinematography-color' => '/92X8DA1Ru0P9SPYD1GJFtviJ8fI.jpg 2050',
        'costume-design-color' => '/w9AdKMVXNf1ZPFLAhajy7XQkAVl.jpg 2050',
        'directing' => '/pdAiGxDY3ZCbvwueQ1AGQHtRcV9.jpg 3299',
        'film-editing' => '/nugqIyvU8IxHBTrLuiRYYu9TYXQ.jpg 1544',
        'music-original-song-score-or-adaptation-score' => '/awickdREOiQR9Cf3t4vxuW9aDwZ.jpg 1280',
        'best-picture' => '/ybIWxsomO35js9BTEiJ3dOahP6y.jpg 2050',
        'sound-mixing' => '/3QHvlNz65JUlA3pL9QtNNxNeg1p.jpg 1280',
    ),
    'tt0203009' => array( // Moulin Rouge
        'actress-in-a-leading-role' => '/pAOihpEDa9fFlrYKqcX7e1DrxbY.jpg 1357',
        'art-direction' => '/4l0dVNrJGD2DjRgfimr3CoIU3rg.jpg 3840',
        'cinematography' => '/6ptZh7ifZjoh2AxeY9i9tVCD0ZV.jpg 2560',
        'costume-design' => '/5eQGuJNpItRy5aHNACh13UWOBHY.jpg 1423',
        'film-editing' => '/wgUkYHmXGxsG8Suz18YTHrqov37.jpg 1422',
        'makeup-and-hairstyling' => '/pAOihpEDa9fFlrYKqcX7e1DrxbY.jpg 1357',
        'best-picture' => '/4MdzsWBqu7FMbSb3igzwR1Zqi6s.jpg 3840',
        'sound-mixing' => '/6ptZh7ifZjoh2AxeY9i9tVCD0ZV.jpg 2560',
    ),
    'tt0088939' => array( // The Color Purple
        'actress-in-a-supporting-role nm0001856' => '/6cV9UiM0yqeTfBb8qjSVKYpdNns.jpg 2910',
        'art-direction' => '/iD1zoYtRSLaO8DhA3MeCtAds0MB.jpg 1920',
        'cinematography' => '/5yBas9JS0zKJgj74fV29u3LnOBd.jpg 1920',
        'costume-design' => '/vh9eGPT0hu431I0fSaG9dBME6xx.jpg 1920',
        'makeup-and-hairstyling' => '/6cV9UiM0yqeTfBb8qjSVKYpdNns.jpg 2910',
        'music-original-score' => '/euVGsRojWYjUmnZ5HHE9JOMJUHm.jpg 1920',
        'music-original-song' => '/2Iv6EDfEsf0fvmskfjvxbBJ8GdG.jpg 2891',
        'best-picture' => '/cKDyXTyDAJcXs1o6kyPHez8S6B.jpg 1920',
        'writing-adapted-screenplay' => '/lzBt2mHsGjN2evu7Jck12BxOsSM.jpg 2896',
    ),
    'tt0053291' => array( // Some Like It Hot
        'actor-in-a-leading-role' => '/qey5D2nr6e1qgU1bd9e02toAMQ0.jpg 1280',
        'art-direction-black-and-white' => '/jhtwnfqmzcrqIRu27uuNpePkBvD.jpg 1920',
        'cinematography-black-and-white' => '/2vlaLftiNHewoqNWCEgUBIlFKcx.jpg 1777',
        'costume-design-black-and-white' => '/h0SF0DCWjwokJow9hH1Qzr0eCBb.jpg 1920',
        'directing' => '/7034kJknAf9EWhDQUK0naHLJwjh.jpg 1920',
        'writing-adapted-screenplay' => '/sUk4f7vsbWWTXCwRvluf1Km7ooe.jpg 1920',
    ),
    'tt0061722' => array( // The Graduate
        'actor-in-a-leading-role' => '/5AvnPGt1ILVu6e7wGlgMkefR3Eq.jpg 1280',
        'actress-in-a-leading-role' => '/3e9FAmXCNhK5eRazmCBB9I8nby8.jpg 3840',
        'actress-in-a-supporting-role' => '/yIrw2qneWtQSIeec09WZqOdg5Wk.jpg 2244',
        'cinematography' => '/jZm9EZl26iZ9fDhgBGrBE8uyfzF.jpg 3840',
        'directing' => '/2doLbuDsMVbibPUApJbiqj2l2Ri.jpg 2286',
        'best-picture' => '/wN1RVpYuAy4TXc0BErjr4QKUgZD.jpg 3840',
        'writing-adapted-screenplay' => '/i6DBIPnNvnbEmk4EWJAJ5OjDFsE.jpg 3840',
    ),
    'tt0338751' => array( // The Aviator
        'best-picture' => '/j5PhVrC3dewHlF9gh5vaqNGw93N.jpg 1451',
        'directing' => '/sUuhGzhC7NPazMW2HfNOBvpEWbC.jpg 2080',
        'actor-in-a-leading-role' => '/hS2gjY4rbKi3G1jyx8sGnwCWPD5.jpg 1920',
        'actress-in-a-supporting-role' => '/xCciOvQ3YtphYRGzTyLkDFSRV49.jpg 2080',
        'writing-original-screenplay' => '/9dOl7KxgdoTrnzLkDxUVlyJUsr9.jpg 2080',
        'cinematography' => '/4Q4LMTia5EJXXLjzr6R9PZ0Rq6D.jpg 1436',
        'film-editing' => '/xCciOvQ3YtphYRGzTyLkDFSRV49.jpg 2080',
        'art-direction' => '/iYpcwdlcXHUqBuHF2xPE7sCaDWA.jpg 1920',
        'costume-design' => '/hS2gjY4rbKi3G1jyx8sGnwCWPD5.jpg 1920',
        'sound-mixing' => '/o5R4qvAVpOnsGRIfVqsfTpO1iGt.jpg 1451',
    ),
    'tt2562232' => array( // Birdman or (The Unexpected Virtue of Ignorance)
        'best-picture' => '/6LOOcEf9rKVFqaXRqqs6Mgm8p3P.jpg 1920',
        'directing' => '/6LOOcEf9rKVFqaXRqqs6Mgm8p3P.jpg 1920',
        'actor-in-a-leading-role' => '/hHzoSeV7huS6eVif14uJdzktxHc.jpg 1920',
        'actor-in-a-supporting-role' => '/jJV2T1xZmto7vVt6Ugc3c88ENEE.jpg 1920',
        'writing-original-screenplay' => '/xO057UxvLqIXbrWmO2dvV6EIeQJ.jpg 1920',
        'cinematography' => '/l8y3kyTnsETWTe32aWo6WNEtzBY.jpg 1920',
        'sound-mixing' => '/vZ5CKQaVCOG7BTXGEjDJKysLhmc.jpg 1920',
        'sound-editing' => '/BIYDP5MVJsvb86PCKzRZMqm7mI.jpg 1920',
    ),
    'tt2080374' => array( // Steve Jobs
        'actor-in-a-leading-role' => '/yBbC36JiUzWdxXG8hpDfgKET7nJ.jpg 1920',
        'actress-in-a-supporting-role' => '/7SLPkmdKtGPxvFJKFB9iuagnE1n.jpg 2293',
    ),
    'tt0368794' => array( // I'm Not There
        'actress-in-a-supporting-role' => '/pQ043DrvfM2FzwXfK1gqgowLxGA.jpg 2180',
    ),
    'tt0093010' => array( // Fatal Attraction
        'best-picture' => '/pX9m4X3fCmpqlZJ1PGKWkepZWFV.jpg 2914',
        'directing' => '/nIZR5TStRmJSjHWwoxxAvR4Epwu.jpg 1920',
        'actress-in-a-leading-role' => '/cpTHaaGA7HuueA1Wjaor7sBr30p.jpg 2916',
        'actress-in-a-supporting-role' => '/gOHb37zlai1muOhiTeOiNlzzJWG.jpg 1280',
        'writing-adapted-screenplay' => '/yBXOVo6P5dFlKyYY7M1yBJSBkVV.jpg 1920',
        'film-editing' => '/jbrgMQ9SklvgymBNtgw86P5tBON.jpg 1280',
    ),
    'tt0120737' => array( // The Lord of the Rings: The Fellowship of the Ring
        'writing-adapted-screenplay' => '/vUnwRpgX2eMBfEBXukHRhgSWuXi.jpg 1494',
        'cinematography' => '/o4ga2PIlLN8jbXjiCpcoqKM2OQX.jpg 3000',
        'art-direction' => '/i8uh9Is4x98xIW1IynkrEMhk8EB.jpg 1420',
        'makeup-and-hairstyling' => '/k14FKUpgcEzPOMwLm9lfh2L0tXK.jpg 3840',
        'music-original-score' => '/c9aAo0IoJTN806bIJMmzvgXA0HG.jpg 1428',
        'sound-mixing' => '/zvIk3nsk3Nws8ajbS5fgLbPfsp0.jpg 1920',
        'visual-effects' => '/t4y9kh5pRyVmdPbCcZ9RtDOLv6N.jpg 3840',
    ),
    'tt20221436' => array( // Emilia Pérez
        'actress-in-a-supporting-role nm0757855' => '/bAv9WxewpsuebTAZvoYC1AvTTHD.jpg 1422',
        'cinematography' => '/ayvkP9nKNtNScV6o2FYAmAgkhwA.jpg 3840',
        'directing' => '/xruSSawyzC52BGSKdCrJhnErJrh.jpg 3840',
        'film-editing' => '/86dggq0TT6d8vLW0qNkDtLueCnW.jpg 3840',
        'international-feature-film' => '/GtjT54FgNk39FlOa7NdDuo4Eij.jpg 3840',
        'makeup-and-hairstyling' => '/gOqeNhmEMGQNzbuKSt3QsMt8nq.jpg 1300',
        'music-original-score' => '/s1fYF9j6BqRKp6NCAKfm5MnZcfk.jpg 3840',
        'music-original-song nm4711393' => '/2g2G3pvVuJKeyILDMjI6JvFG4qi.jpg 3840',
        'music-original-song nm1722079' => '/qFV6q03IDhoR5MYbusumRrmnEv1.jpg 3840',
        'best-picture' => '/cMvy9u6J1js6It9qfFykGYZqNUW.jpg 3840',
        'writing-adapted-screenplay' => '/gIMRXl8tWqzlIxCEe9LwmYj999l.jpg 3840',
    ),
    'tt0421715' => array( // The Curious Case of Benjamin Button
        'best-picture' => '/1CiPWm1JEGd8IwyXDDW1L3FwSw8.jpg 1920',
        'directing' => '/7rrtElpfu0oWwqZW4kMZMQxpF5t.jpg 2000',
        'actor-in-a-leading-role nm0000093' => '/gfkykyMjp0astTw26aRdUwIOxQm.jpg 1420',
        'cinematography' => '/58EO8HvKJmDcTknr4Nqwp2WkZcx.jpg 1920',
        'art-direction' => '/9gMTjPSPyFhiAUuBGuu4j4BE5Tm.jpg 1920',
        'costume-design' => '/gfkykyMjp0astTw26aRdUwIOxQm.jpg 1420',
        'makeup-and-hairstyling' => '/gfkykyMjp0astTw26aRdUwIOxQm.jpg 1420',
        'visual-effects' => '/58EO8HvKJmDcTknr4Nqwp2WkZcx.jpg 1920',
    ),
    'tt7286456' => array( // Joker
        'actor-in-a-leading-role nm0001618' => '/4pJfWgfAmDVdRx4Y4epkWftbLyd.jpg 1839',
        'directing' => '/mT2wADxg78FQNcF8zPSBu1XNga1.jpg 3840',
        'film-editing' => '/r7TyaFM7r6UU7CsovTnpwhVFEtQ.jpg 2933',
        'music-original-score' => '/6komHCcmYhM0FuQS9btlfaoN5pD.jpg 1646',
        'best-picture' => '/o4delgbg7pl2ktJINmcua1kkiM8.jpg 1849',
        'sound-editing' => '/e89BFT5P8baD1lE6RqljYCa76Ms.jpg 1808',
        'sound-mixing' => '/mAPn6fSghq0FJq13XmtKdDc1Isr.jpg 1646',
    ),
    'tt0970179' => array( // Hugo
        'art-direction' => '/s1EdbK3853jdoeOumZ6yWPLpvM3.jpg 1920',
        'cinematography' => '/yOo3is4AaxV64HQhx3pQihIZR1h.jpg 1280',
        'directing' => '/5ey0tkihkRtAq5FKPvtQBuOkd0i.jpg 1920',
        'film-editing' => '/wLPmodMFSaONqkgEuK7Xc4lKiFn.jpg 1920',
        'sound-editing' => '/uVNVvxh21vl2S3ffTF22AsvySlC.jpg 1920',
        'sound-mixing' => '/c93O61cev7RJwncPdIu4mPI50QF.jpg 1920',
        'visual-effects' => '/wLPmodMFSaONqkgEuK7Xc4lKiFn.jpg 1920',
        'writing-adapted-screenplay' => '/qaSP8ysrer51tMRasMUeFpSzxOG.jpg 3022',
    ),
    'tt0076245' => array( // Julia
        'actor-in-a-supporting-role nm0001673' => '/9N5rU9wSAoFd3kMXDCLCZusX3OS.jpg 1886',
        'actress-in-a-leading-role nm0000404' => '/9N5rU9wSAoFd3kMXDCLCZusX3OS.jpg 1886',
        'actress-in-a-supporting-role nm0000603' => '/9N5rU9wSAoFd3kMXDCLCZusX3OS.jpg 1886',
        'writing-adapted-screenplay' => '/9N5rU9wSAoFd3kMXDCLCZusX3OS.jpg 1886',
    ),
    'tt8999762' => array( // The Brutalist
        'actor-in-a-leading-role nm0004778' => '/13M49lulPIULLd1y1AeMGI9K2AF.jpg 1440',
        'actor-in-a-supporting-role nm0001602' => '/cSBngDb4ZNdNWxoBn5TVr5AIA7j.jpg 3840',
        'actress-in-a-supporting-role nm0428065' => '/89IWeKNFE2QFrET762C6TdeKjbs.jpg 3586',
        'cinematography' => '/k06yv6jQmEQwVs5nnbnSXbySkLG.jpg 3840',
        'directing' => '/iKXXPYBWQ0B6BMRHAFbg3wKafWb.jpg 3840',
        'film-editing' => '/eQfsww1brf0BQfhxegtZ8zgHrVz.jpg 3586',
        'music-original-score' => '/wRS9B6Ew6ryBVxFhE8DqbZJ5OjK.jpg 3840',
        'best-picture' => '/hmZnqijPaaACjenDkrbWcCmcADI.jpg 3840',
        'art-direction' => '/lC5cuFszwg0DZIfxk86aXroO8Lc.jpg 3600',
        'writing-original-screenplay' => '/t1VVXm37cIZOzByNFrZcsHYqZyi.jpg 3840',
    ),
    'tt7131622' => array( // Once upon a Time...in Hollywood
        'actor-in-a-leading-role nm0000138' => '/ycyw7GA6DUm8w9SQXzbyPEVMDHf.jpg 1420',
        'actor-in-a-supporting-role nm0000093' => '/s8i4F6e34F1A1sT5SINmYMBN12N.jpg 2842',
        'cinematography' => '/rB1EOw3SMVMj3iRmuiqm4Sm3Az.jpg 3840',
        'costume-design' => '/1tXicOc8CKf1txfccgSRkT15ZmY.jpg 2841',
        'directing' => '/hXLgAHORpq96y5y16lwcRzajpM9.jpg 3840',
        'best-picture' => '/hgtPlWqFCUwlezE8KdAWTN4P8zR.jpg 3840',
        'art-direction' => '/ycyw7GA6DUm8w9SQXzbyPEVMDHf.jpg 1420',
        'sound-editing' => '/fcjFkYS2yhzVUpwnUC6epoT4lyf.jpg 2105',
        'sound-mixing' => '/tcSdjt7sxNq4XTTJi59jlud5vv0.jpg 1920',
        'writing-original-screenplay' => '/zLN3pL1TAFaR1WwtXExyDRvKAWX.jpg 2843',
    ),
    'tt0311113' => array( // Master and Commander: The Far Side of the World
        'art-direction' => '/xeHNTxV31Mt41opUijqCd6MuWWE.jpg 2840',
        'cinematography' => '/h9jOgR4v7wkmHxywQbv7ldIdmew.jpg 1920',
        'costume-design' => '/oQIqrMCqRdtMizC3hpIOnIn8KXt.jpg 1920',
        'directing' => '/6TzdmnA0HfVWtvHtUFGtGsMi1m0.jpg 1920',
        'film-editing' => '/12Ui7xgjw3q8bzM4HijN27m0EZk.jpg 2840',
        'makeup-and-hairstyling' => '/kmyvENx9XeXTPjJpJxPrvo0czAD.jpg 1920',
        'best-picture' => '/gVgoTjXb8oPs0mN9YIeTprsBtoJ.jpg 2830',
        'sound-editing' => '/zy3Da66ZNu1lMiFNuDva4wrYRan.jpg 2844',
        'sound-mixing' => '/oVSzg1XGeZgaWbfI75bK3A6vkas.jpg 1423',
        'visual-effects' => '/eXXLW7vib0n6WrYNoXXW2hxlsUl.jpg 2840',
    ),
    'tt10618286' => array( // Mank
        'actor-in-a-leading-role nm0000198' => '/mVfDMLBtEGHw763rTcDbx7XMIib.jpg 1280',
        'actress-in-a-supporting-role nm1086543' => '/sU4ZaQDM7Z4ZfGjI37Nh2PRCLNA.jpg 1920',
        'cinematography' => '/lcTbeMlVfSm3FrbVGTPQSG1d75c.jpg 2972',
        'costume-design' => '/8PnHdrd1e6TZH5KdeJhtS9ZJ1Dv.jpg 1550',
        'directing' => '/paxk1e4fkraJde16WfZH9sswdKc.jpg 1547',
        'makeup-and-hairstyling' => '/fZSkTE1nk7WB0wHj6v9vPmaNBOJ.jpg 1547',
        'music-original-score' => '/bEOgH14wSbyPWVUgkSEbK3dO0Vo.jpg 1541',
        'best-picture' => '/lcTbeMlVfSm3FrbVGTPQSG1d75c.jpg 2972',
        'art-direction' => '/eH0WxFTeNpEChrJeg2AlgXMvTxB.jpg 1547',
        'sound-mixing' => '/tc7u5fvoTB658sDkXfNspK7FESS.jpg 1550',
    ),
    'tt0075148' => array( // Rocky
        'actor-in-a-leading-role nm0000230' => '/na4trij3NCasLoKAkuNnCMV8Gpb.jpg 1781',
        'actress-in-a-leading-role nm0001735' => '/6W8JQxjz6go8YSbR2kkpFll31py.jpg 3680',
        'directing' => '/r73pJKDOaCGiubkdZBnFJZUXZnn.jpg 1781',
        'film-editing' => '/lowP61AQNIU59xiVgIAXQVWdgVM.jpg 3680',
        'music-original-song' => '/wC36tEU7AqP5llAvjXkZhZ248tX.jpg 1600',
        'best-picture' => '/r73pJKDOaCGiubkdZBnFJZUXZnn.jpg 1781',
        'sound-mixing' => '/nKrbDOaTiRk4BdZD5nmmYTIArAA.jpg 1795',
        'writing-original-screenplay' => '/sQ4a6wCUUNh4RTkkGjurM577sLl.jpg 3680',
    ),
    'tt0046250' => array( // Roman Holiday
        'actress-in-a-leading-role nm0000030' => '/6A3I9UzGQzsaMK3KMoBFk41R61v.jpg 2910',
        'cinematography-black-and-white' => '/6A3I9UzGQzsaMK3KMoBFk41R61v.jpg 2910',
        'costume-design-black-and-white' => '/oqhc1FflJVZJRG38haywo8TCjOP.jpg 1280',
        'directing' => '/kVDMitNa75Csy5VPv6n3XCrejvn.jpg 1479',
        'film-editing' => '/5NB43brJA26eHBmHu6fbby13c2X.jpg 3840',
        'best-picture' => '/oqhc1FflJVZJRG38haywo8TCjOP.jpg 1280',
        'writing-original-story' => '/zupdRASbswr92lkYXcUVmJyZ3I6.jpg 3840',
    ),
    'tt1010048' => array( // Slumdog Millionaire
        'cinematography' => '/nbbLwrvHpaH1nCNKpBuUPDtJtTV.jpg 1280',
        'directing' => '/jfdkutGhu90U6Ps03nQy4znwcdX.jpg 1280',
        'film-editing' => '/jfdkutGhu90U6Ps03nQy4znwcdX.jpg 1280',
        'music-original-score' => '/nbbLwrvHpaH1nCNKpBuUPDtJtTV.jpg 1280',
        'music-original-song nm0347899' => '/nbbLwrvHpaH1nCNKpBuUPDtJtTV.jpg 1280',
        'music-original-song nm1756665' => '/nbbLwrvHpaH1nCNKpBuUPDtJtTV.jpg 1280',
        'best-picture' => '/jfdkutGhu90U6Ps03nQy4znwcdX.jpg 1280',
        'sound-mixing' => '/jfdkutGhu90U6Ps03nQy4znwcdX.jpg 1280',
        'writing-adapted-screenplay' => '/jfdkutGhu90U6Ps03nQy4znwcdX.jpg 1280',
        'music-original-song' => '/nbbLwrvHpaH1nCNKpBuUPDtJtTV.jpg 1280',
    ),
    'tt0082846' => array( // On Golden Pond
        'actor-in-a-leading-role nm0000020' => '/gZ28USipRHOzwEZ9l1i4MMMkjvR.jpg 1920',
        'actress-in-a-leading-role nm0000031' => '/o5LNueFlv87PUbjhuva0uogzqHj.jpg 1920',
        'writing-adapted-screenplay' => '/gZ28USipRHOzwEZ9l1i4MMMkjvR.jpg 1920',
    ),
    'tt0066206' => array( // Patton
        'actor-in-a-leading-role nm0001715' => '/z3a8VQ8QKolLe7EW9ovIG7Negmy.jpg 1920',
        'best-picture' => '/3oa1aBgFEfm5d1fbSwafo9a4RG4.jpg 1920',
        'art-direction' => '/yhEYs5rzkDuOqINFoptV7BVU1av.jpg 1920',
        'directing' => '/3oa1aBgFEfm5d1fbSwafo9a4RG4.jpg 1920',
        'film-editing' => '/z3a8VQ8QKolLe7EW9ovIG7Negmy.jpg 1920',
        'writing-original-screenplay' => '/z3a8VQ8QKolLe7EW9ovIG7Negmy.jpg 1920',
        'sound-mixing' => '/yhEYs5rzkDuOqINFoptV7BVU1av.jpg 1920',
    ),
    'tt0101516' => array( // Bugsy
        'art-direction' => '/y2lcTeLo00wsDrvNBTYTnNbwcQw.jpg 1280',
        'cinematography' => '/6sGeMIHqIRTNgJOnq6tGL9CZsn4.jpg 1920',
        'costume-design' => '/6sGeMIHqIRTNgJOnq6tGL9CZsn4.jpg 1920',
        'directing' => '/6sGeMIHqIRTNgJOnq6tGL9CZsn4.jpg 1920',
    ),
    'tt0065377' => array( // Airport
        'actress-in-a-supporting-role nm0371040' => '/nHcjTUCFObDQgzGviq066VVDw8j.jpg 1450',
        'cinematography' => '/ccvcaMlAjLbtWsTFl125irN9Kkz.jpg 1449',
    ),
    'tt0057590' => array( // Tom Jones
        'actor-in-a-leading-role nm0001215' => '/tqXoJ50vIUW4YxLJ4lFm2Y9j22Q.jpg 1600',
        'actress-in-a-supporting-role nm0162283' => '/4WkyyTw0WRxrtNLUdd4jcjxjx5N.jpg 1600',
        'best-picture' => '/qR2i3xDfIFew4qcxSCpXHmMuDgR.jpg 1600',
        'directing' => '/qR2i3xDfIFew4qcxSCpXHmMuDgR.jpg 1600',
        'art-direction-color' => '/4WkyyTw0WRxrtNLUdd4jcjxjx5N.jpg 1600',
    ),
    'tt32916440' => array( // Marty Supreme
        'actor-in-a-leading-role nm3154303' => '/9s9N54lNhRS200qbA4XrEC46mRr.jpg 1280',
        'casting' => '/3MJeqgx9T655wFiv3mIVUQJN2Ch.jpg 3200',
        'cinematography' => '/ajHsRM4D2YEqlKpJlkftgIAVow.jpg 3840',
        'costume-design' => '/jT8P4cc3C4Tm1vDz9DfPkvPSajo.jpg 3840',
        'directing' => '/qKWDHofjMHPSEOTLaixkC9ZmjTT.jpg 3840',
        'film-editing' => '/194alDdyr6hloSkWU3DEbHMQ7zW.jpg 3520',
        'best-picture' => '/r4AIFZ36z5ORgon2yafYwdsSJFy.jpg 1280',
        'art-direction' => '/3s8Ti5dg9iJnK0OX960UihdawZt.jpg 3200',
        'writing-original-screenplay' => '/74SjgNVivrrWQBVf0jSxn0pMK9t.jpg 3520',
    ),
    'tt27714581' => array( // Sentimental Value
        'actor-in-a-supporting-role nm0001745' => '/660wPHQtyanLAfu41n94GSu4M6H.jpg 3840',
        'actress-in-a-leading-role nm4561559' => '/wLy8Tkh4hVen9f6tDyxdb2pAWTj.jpg 2460',
        'actress-in-a-supporting-role nm1102577' => '/brM6o2av8Nya9hS4Q1F1iJpqcgU.jpg 2460',
        'directing' => '/gpVaN1yFBahSzGUT4JsbjXRUISo.jpg 2460',
        'film-editing' => '/xRNA4CbA1U4viyZ1W1dMFx1fLE1.jpg 3840',
        'international-feature-film' => '/wLy8Tkh4hVen9f6tDyxdb2pAWTj.jpg 2460',
        'best-picture' => '/kIeefv6aAn4uxD2NgOYyCJP8A53.jpg 1842',
        'writing-original-screenplay' => '/8yEQ4SKRWa9VrUf1FfAtcUTMAZx.jpg 2460',
    ),
    'tt11813216' => array( // The Banshees of Inisherin
        'actor-in-a-supporting-role nm0322407' => '/eSaZq7INbWHqx3UsTU28Thgd0qU.jpg 1280',
        'film-editing' => '/mDIfgLpE5YP0ZGioHqQQphm4X39.jpg 1280',
        'best-picture' => '/aOthmrZF36N87sLx2KIxvrVKI8Y.jpg 2135',
        'writing-original-screenplay' => '/uzpgN7bOsnLyaQ762j3CPvYWEC1.jpg 1280',
    ),
    'tt0119217' => array( // Good Will Hunting
        'actor-in-a-leading-role nm0000354' => '/vzmM34UrSXCl4n4XBudAMVrNAj0.jpg 2560',
        'actor-in-a-supporting-role nm0000245' => '/w2fHpncFGNIS86299bhQYyzCox2.jpg 1552',
        'directing' => '/d71z1Vvs0oEShcGCogZNpgyMQvK.jpg 1552',
        'film-editing' => '/u4XNmJQqIwVdKtEmFxyVBCEDRsk.jpg 1552',
        'music-original-score' => '/wOMbe0DprpHTYe4QEGVTxF3ik4A.jpg 1414',
        'music-original-song' => '/3rpmi3eMW2U6LFsrRqfdSOO13YD.jpg 1552',
        'best-picture' => '/1TDYS2dFPahK0H1AQ5z7hS0Gefx.jpg 1552',
        'writing-original-screenplay' => '/oPzj6AKTR2wJyayChoSLiSz9H1x.jpg 1552',
    ),
    'tt0097239' => array( // Driving Miss Daisy
        'actor-in-a-leading-role nm0000151' => '/ymQLFqcD4JOhLokDcC6xJwg79Wl.jpg 1920',
        'actor-in-a-supporting-role nm0000101' => '/iaNQpYKaebaooBXtSuvFlKdj9x1.jpg 1920',
        'actress-in-a-leading-role nm0001788' => '/jVEylZDkmhLJALD97Mrr75CgKFu.jpg 1920',
        'art-direction' => '/pPR7nLvaRIhHHkSeWO0ULlYhDdK.jpg 1920',
        'costume-design' => '/dCaXuSEsw8wMvs66gomr2NSkVp9.jpg 1920',
        'film-editing' => '/oxnPlPTIJoIUONhwk1NKV69XVR6.jpg 1920',
        'makeup-and-hairstyling' => '/6knGej9JQr7E42XJEw7CTKc4uqI.jpg 1920',
        'best-picture' => '/oxnPlPTIJoIUONhwk1NKV69XVR6.jpg 1920',
        'writing-adapted-screenplay' => '/oxnPlPTIJoIUONhwk1NKV69XVR6.jpg 1920',
    ),
    'tt0077663' => array( // Heaven Can Wait
        'actor-in-a-leading-role nm0000886' => '/4hnuQfAjaiUpFgTn8nMk5AyMZdt.jpg 1920',
        'actor-in-a-supporting-role nm0912001' => '/xd4OUZQt9lXurljHJ5CcAt5ZhDT.jpg 1920',
        'actress-in-a-supporting-role nm0001007' => '/Abl88spIvgr0EAAsIaYwEN8oZN3.jpg 1920',
        'art-direction' => '/7O7m1FlTYloLIsBS6AO0g5KOGco.jpg 1920',
        'cinematography' => '/leddzr7XsLZF6poczpMsHlX0drN.jpg 1920',
        'directing' => '/fCbytkN8mfjs5DAwiWmOXj3UaRK.jpg 1920',
        'music-original-score' => '/ZgepuA9cDgPK7UnMPWqL95SlKD.jpg 1920',
        'best-picture' => '/7LXNrXTWPyxyk3prhSk9UhHEaJR.jpg 1920',
        'writing-adapted-screenplay' => '/7bz9BrORav7HZnuIS0oXPG9R9nM.jpg 1920',
    ),
    'tt0056937' => array( // Cleopatra
        'actor-in-a-leading-role nm0001322' => '/kdxnTyLT7jet0C0PUz7KYl91vSq.jpg 3840',
        'art-direction-color' => '/w4xvyQFsgBtO96iqmQFX3xGlqP5.jpg 1312',
        'cinematography-color' => '/zLGRtDG96DnPoE53DeMkatcqfEi.jpg 1423',
        'costume-design-color' => '/sE9d5D4lXhcxlVVnEjwHTcgnJ9G.jpg 1920',
        'film-editing' => '/5vFZEWYIi57StGAvQr9t1smyoCV.jpg 1920',
        'music-original-score' => '/9jqMBT8XQgp3M1bQwyXiD6CmVaV.jpg 3840',
        'best-picture' => '/uyPi284vZB45PvrsgG0yEX6833X.jpg 1920',
        'sound-mixing' => '/jXvXldKN6rrs5INDYQoRZFVqfXx.jpg 3840',
        'visual-effects' => '/yDoTa6haYmS9YKh8jCFMqZG8CiO.jpg 1920',
    ),
    'tt0051658' => array( // Gigi
        'art-direction' => '/i02TlH9sFLNDldKKFOR8UHux93N.jpg 3840',
        'cinematography-color' => '/bfcSV400HY4G0wv1o2aTlvtw7wD.jpg 1419',
        'costume-design' => '/dDIagOmG3mbQAEM6w5daCwTkrRE.jpg 1422',
        'directing' => '/37GkqNY01lI2Qurfnvm1lP8KFcQ.jpg 1422',
        'film-editing' => '/mGxTYDrRDlIJrhneh4JJ7MKbqng.jpg 1419',
        'best-picture' => '/i02TlH9sFLNDldKKFOR8UHux93N.jpg 3840',
        'writing-adapted-screenplay' => '/yoLmJqa6y5S1z9Flx0LIUAgGZnh.jpg 1419',
        'music-original-song' => '/dQaTvFcb5DmaZKMLn0vjGQ4r9Ff.jpg 1422',
        'music-original-song-score-or-adaptation-score' => '/mAX16yYqnV9LbUpeMUU7suPjGsr.jpg 3840',
    ),
    'tt0036868' => array( // The Best Years of Our Lives
        'actor-in-a-leading-role nm0545298' => '/eOrDEZ6E4PSsfKWmgxU8cXeCry9.jpg 1477',
        'actor-in-a-supporting-role nm0751174' => '/lxzaxQaJI8Z55nxGNvhX5h0UAKF.jpg 1920',
        'directing' => '/aSnwizTCKy9pl3PuUTQM8MeDFB4.jpg 2048',
        'film-editing' => '/eOrDEZ6E4PSsfKWmgxU8cXeCry9.jpg 1477',
        'music-original-score' => '/ym43UCxjduzqDLk35DfPJSziLdr.jpg 3840',
        'best-picture' => '/aSnwizTCKy9pl3PuUTQM8MeDFB4.jpg 2048',
        'sound-recording' => '/eOrDEZ6E4PSsfKWmgxU8cXeCry9.jpg 1477',
        'writing-adapted-screenplay' => '/qqQKsOZJnUQT3l8mS8KMwf335wm.jpg 2450',
        'special-award' => '/lxzaxQaJI8Z55nxGNvhX5h0UAKF.jpg 1920',
    ),
    'tt0075860' => array( // Close Encounters of the Third Kind
        'art-direction' => '/u9ZLyLvqHY5VDjn0Rs4LKAklsAV.jpg 1920',
        'cinematography' => '/q1T9o5NRcyvxdxvsLrl4ddwwtH0.jpg 1920',
        'directing' => '/i7b8KijZZOcCLdmCy6c10vZyx2D.jpg 3840',
        'film-editing' => '/uIJGaNI80U1NkBbpPUu2ohhu6AS.jpg 1420',
        'music-original-score' => '/7JB2maLLY5SuW3wPVik3OHMlzla.jpg 1920',
        'sound-mixing' => '/2mSt30COwqZxiZF7whmWmWBuIsU.jpg 3840',
        'visual-effects' => '/9Gdb0xwAAxHQleaShTpfz3tJ5sY.jpg 3840',
        'special-achievement-award-sound-effects-editing' => '/lgOGgFeSnvAixhlblG7FVo8vDYY.jpg 1920',
    ),
    'tt0119488' => array( // L.A. Confidential
        'actress-in-a-supporting-role nm0000107' => '/49hnSwSGnLWyZdMs57KcTF93oD4.jpg 2193',
        'sound-mixing' => '/hqaIrwrAC4hfsfo8kQI269Klc7R.jpg 2172',
        'writing-adapted-screenplay' => '/66YiMCeDXsz1cDS3DVQ9TfTsF4m.jpg 2181',
    ),
    'tt0105695' => array( // Unforgiven
        'art-direction' => '/4hCOD24p1wm40uVk9qT4Gvn1AwI.jpg 3840',
        'directing' => '/KZYPIbm4MpPTpdXg73V2MJ0E1y.jpg 1920',
        'film-editing' => '/9wQ2Cdo36M2QhZbJQ81pdF3mnn9.jpg 3840',
        'best-picture' => '/sy9jcDQX3bPSqHDk2dlZwOkixY3.jpg 2750',
        'sound-mixing' => '/jG4rkz9VGVsRD9WQRM6Jhak3ftz.jpg 2550',
        'actor-in-a-supporting-role' => '/eoVN2EDjwxqD8MXOKZcGcP7GF5i.jpg 2240',
    ),
    'tt0104454' => array( // Howards End
        'actress-in-a-leading-role nm0000668' => '/jf7BZuY25dBjcZ5Jm6wLrGeEvHm.jpg 1920',
        'actress-in-a-supporting-role nm0000603' => '/eZbV8DqRlprwZv8prASKgWMpXsW.jpg 1920',
        'art-direction' => '/jG31DU0KGvz5iQKaFN8xcXSszny.jpg 1920',
        'cinematography' => '/3T12g2iifEjLtZgLTJ7RMt2P4y6.jpg 1920',
        'costume-design' => '/iPNM5KXy97k4pkitq0kBOr1BaEh.jpg 1920',
        'directing' => '/dZGwGa2zNjZyYSXuDDnBSc9yIVe.jpg 3223',
        'music-original-score' => '/zkMVyNKIeO4kIBRlbiLVYfA9pbF.jpg 3057',
        'best-picture' => '/xHE59b3cgjW3Mab2Ob608nxJoRA.jpg 1920',
        'writing-adapted-screenplay' => '/3ltMsffU9Y1K1potfTmFw12kJvu.jpg 1920',
    ),
    'tt0065088' => array( // They Shoot Horses, Don't They?
        'actor-in-a-supporting-role nm0949574' => '/487qGExDUSwNc4lqVphXRqxp8ZY.jpg 2002',
        'actress-in-a-leading-role nm0000404' => '/j1b6Z4uCUtcvpvTFwN2WkZhoPmZ.jpg 2080',
        'art-direction' => '/mx5JBG91qJFuovydIvC2RkYZhxg.jpg 1280',
        'costume-design' => '/iYggH1Ix8TUstUXZ2n8W3VxdCJW.jpg 1280',
        'directing' => '/tyQeBPZnf7pRFoGzBv7m2APWyre.jpg 1920',
        'film-editing' => '/vnOTPLo30jF17gTbxhR7RM8uJnD.jpg 2002',
        'music-original-song-score-or-adaptation-score' => '/pIakaq7JyLs1A3jUtMAAiCP1Mr.jpg 2080',
        'writing-adapted-screenplay' => '/5O5LoxhlJSMaCcnE3czm12XeZNO.jpg 1280',
    ),
    'tt0069113' => array( // The Poseidon Adventure
        'actress-in-a-supporting-role nm0001859' => '/a2Ic6c0nSDmqKnzDHQihJhTvzFF.jpg 1920',
        'costume-design' => '/p1bpnk6w9RFeNrffG6AtY5E8MoK.jpg 1280',
        'special-achievement-award-visual-effects' => '/a2Ic6c0nSDmqKnzDHQihJhTvzFF.jpg 1920',
        'music-original-song' => '/p1bpnk6w9RFeNrffG6AtY5E8MoK.jpg 1280',
    ),
    'tt5013056' => array( // Dunkirk
        'cinematography' => '/rSI8S4AQIP9qjlbKKs0SB4NUm3J.jpg 1488',
        'directing' => '/zzCIcFTjWG86vfcxRy4BIAQ1Mwp.jpg 2143',
        'film-editing' => '/wOcvBLTlFfsuCBxKYNTAF4h7xDo.jpg 3840',
        'music-original-score' => '/fahxulJbsgqpCVBe8BvwTq7G5w0.jpg 1280',
        'best-picture' => '/nB6X5FvXDTlMB5d9R6KbQopVfhI.jpg 2160',
        'art-direction' => '/kdSsUC9DpREwFFPeqPgAaxzE3UT.jpg 1920',
        'sound-editing' => '/aad0ooSDLvQTG8o0RvtWqQxcOXr.jpg 2048',
        'sound-mixing' => '/A3SFGbU7HVnqn176Fg3PDYgj9c6.jpg 1920',
    ),
    'tt2543164' => array( // Arrival
        'cinematography' => '/lO5pFsXSwO7gkUbkhx4W6nooyVe.jpg 1392',
        'directing' => '/iJVkLpu0BhwhcwEMGV5vPh1pWA.jpg 1437',
        'film-editing' => '/kJowcKv68iQQGerduSeEKbPwrKi.jpg 1424',
        'sound-editing' => '/8MUZz7oPXQftFTslZpRP3CVMOoq.jpg 3840',
    ),
    'tt1285016' => array( // The Social Network
        'actor-in-a-leading-role nm0251986' => '/qaDCLzQQNZBoZPcTOVhT7U5l73J.jpg 1420',
        'directing' => '/c21XxHcTOWHKbjvPuGm7Kk5tfZY.jpg 2284',
        'film-editing' => '/eFR9ddrPU3ZmwsqbJwxWZxNEMgo.jpg 2000',
        'music-original-score' => '/m3dn1R0feE2ISIRnVUdCQSK3en3.jpg 1420',
        'best-picture' => '/8XUxi4q7Dm3CAu3cToZ9a5LDcLy.jpg 3840',
        'sound-mixing' => '/eFR9ddrPU3ZmwsqbJwxWZxNEMgo.jpg 2000',
        'writing-adapted-screenplay' => '/qaDCLzQQNZBoZPcTOVhT7U5l73J.jpg 1420',
    ),
    'tt11563598' => array( // A Complete Unknown
        'actor-in-a-leading-role nm3154303' => '/fah8hg2yBJtULT0vktHx3noNpJI.jpg 2336',
        'costume-design' => '/jQzD7huYKGy7yqPQuwxwuN22qLG.jpg 2853',
        'directing' => '/lagyRDXO6DX9Me0C1xCPHT0ZbDA.jpg 1280',
        'best-picture' => '/vT1oT1uqYcehlojkb1mQqulmaXJ.jpg 3840',
        'sound-mixing' => '/dudaJdLWttg83W22JSnNB5MVoN7.jpg 3840',
        'writing-adapted-screenplay' => '/31jlgMlWxx548D4k4Mb6EhVbmaO.jpg 1398',
    ),
    'tt20215234' => array( // Conclave
        'actor-in-a-leading-role nm0000146' => '/pYXvpci6KbfJjmKPc4gM3Npzsra.jpg 3840',
        'actress-in-a-supporting-role nm0000618' => '/8Wb3wxU71HuQQR0zhAARPZv8Xpr.jpg 3840',
        'costume-design' => '/9FIlMCzILJQfwA08quDmipfCdyg.jpg 1422',
        'film-editing' => '/3JRFcqa6plaYr9K5Ql0afoy0rCB.jpg 2199',
        'music-original-score' => '/lJiJ1bhcsNwVXdJb0yNJj6eRCBp.jpg 1280',
        'best-picture' => '/1QpIwmntClFqmBLylKBWqz6uv7Z.jpg 1333',
        'art-direction' => '/u2MBHrmMdaX9MDo0lDHPw3Z3d1j.jpg 2155',
        'writing-adapted-screenplay' => '/9FIlMCzILJQfwA08quDmipfCdyg.jpg 1422',
    ),
    'tt1707386' => array( // Les Misérables
        'actor-in-a-leading-role nm0413168' => '/dxf03WtwAzOxXryQEe9HkkAqtZ9.jpg 1826',
        'actress-in-a-supporting-role nm0004266' => '/kKKZPbyLXWiOXqo8H7fHmFSSP17.jpg 1399',
        'makeup-and-hairstyling' => '/dxf03WtwAzOxXryQEe9HkkAqtZ9.jpg 1826',
        'music-original-song' => '/qOhIF9KB6dRK5HVjLyJnOY29zDd.jpg 1829',
        'best-picture' => '/jyMEG09mZhYdW2bhXeJC7d5YwHV.jpg 1919',
        'art-direction' => '/38i6EKfeOw3Q2o4AyYio3BK51T7.jpg 1280',
        'sound-mixing' => '/d6Ppy2D1uazHTO4vYBjahp0x8h5.jpg 1849',
    ),
    'tt0096969' => array( // Born on the Fourth of July
        'actor-in-a-leading-role nm0000129' => '/ylzGTyan34OYXlIF1aAT3ef8LSj.jpg 1920',
        'cinematography' => '/uDqoBNDFqPuEMlEsDo45eTHjswp.jpg 1440',
        'directing' => '/pmWOkoeF0tyRIxt3X5A9tYv8XgA.jpg 2859',
        'film-editing' => '/5abbAFT9BYLBIBUhBaArlotr6gn.jpg 2845',
        'music-original-score' => '/f7i6fHbLCYCtFpagwv5H6Ngp7Mv.jpg 1440',
        'best-picture' => '/pmWOkoeF0tyRIxt3X5A9tYv8XgA.jpg 2859',
        'sound-mixing' => '/eZDr5zaWWDNmZXFNimo1f8mCSxR.jpg 1440',
        'writing-adapted-screenplay' => '/5CSJyslUXvra4f5eGdl4DLM6Pmv.jpg 2863',
    ),
    'tt0090329' => array( // Witness
        'actor-in-a-leading-role nm0000148' => '/w7XsOxZlAzw8nmxFmkPcqMz64Kt.jpg 3840',
        'art-direction' => '/8FqtYU6jUM1EN6yyoDCFElcsOwG.jpg 1920',
        'cinematography' => '/4XRUrsyT4aqMoRMCiD0g7MDl6hn.jpg 1920',
        'directing' => '/c7d1yNss7HBAUuEmA0vyzvGb4sC.jpg 1920',
        'film-editing' => '/w7XsOxZlAzw8nmxFmkPcqMz64Kt.jpg 3840',
        'music-original-score' => '/qyExinvOeJCVlYCVi2YCSgwZPxA.jpg 1920',
        'best-picture' => '/zxtpdgVB3LZnZ5gF2y2OxZMnDRp.jpg 1280',
        'writing-original-screenplay' => '/8Kw52m6urRzmFoKc5KUjwoChy03.jpg 1920',
    ),
    'tt0102138' => array( // JFK
        'cinematography' => '/2ZZPtMWKRIRZDqZuDo809o9eGHg.jpg 2837',
        'film-editing' => '/9DKr3IN451PCFwYpnLJe2L1p7om.jpg 2242',
    ),
    'tt0361748' => array( // Inglourious Basterds
        'actor-in-a-supporting-role nm0910607' => '/j1Vohs3bqlA8zHnRWX3iEBhq2Ip.jpg 1423',
        'cinematography' => '/71xSqfTkNHb1rKqbM2d7MXMjtWv.jpg 1420',
        'directing' => '/snV10wwjldKh465xTy80XKPs9pU.jpg 3840',
        'film-editing' => '/cwo69O0m4vaLkU87GT74PogvTZp.jpg 1280',
        'best-picture' => '/9xjj7lXiGJmCgeLuRS299c8mJ3P.jpg 2708',
        'sound-editing' => '/93TcjhnPpJEVk7wEz6gR3aLR8H5.jpg 1431',
        'sound-mixing' => '/93TcjhnPpJEVk7wEz6gR3aLR8H5.jpg 1431',
        'writing-original-screenplay' => '/yO8iDTvEy1G18EjWRsWMYnVvKPH.jpg 1280',
    ),
    'tt0095953' => array( // Rain Man
        'actor-in-a-leading-role nm0000163' => '/giKVEggktTNk3vL2pGR9FZ7vJcB.jpg 1920',
        'art-direction' => '/7WxEEUTJgfaezvHPPXFucWnTdud.jpg 2955',
        'cinematography' => '/zfiCTGcAFYCBQVtzOesDGutNbTG.jpg 3840',
        'directing' => '/8MKmF8CJ3uDeP43eryQtX0dsybb.jpg 1920',
        'film-editing' => '/giKVEggktTNk3vL2pGR9FZ7vJcB.jpg 1920',
        'best-picture' => '/8MKmF8CJ3uDeP43eryQtX0dsybb.jpg 1920',
        'writing-original-screenplay' => '/zfiCTGcAFYCBQVtzOesDGutNbTG.jpg 3840',
    ),
    'tt0086197' => array( // The Right Stuff
        'actor-in-a-supporting-role nm0001731' => '/pNtFl8lmlE6C9rKTCDkpw1DK4jU.jpg 1600',
        'art-direction' => '/oJgVv1a7IoFn0nLAX33eIPtnqAR.jpg 1600',
        'cinematography' => '/iuu3ocnBp71L3zyl1fecpT6ISej.jpg 1920',
        'film-editing' => '/iuu3ocnBp71L3zyl1fecpT6ISej.jpg 1920',
        'music-original-score' => '/4lyMBZulKBCbTmcFjFZzH8REym7.jpg 1920',
        'best-picture' => '/unh88UOkwdtZR6O1EHgIiJRCfGS.jpg 1920',
        'sound-mixing' => '/pNtFl8lmlE6C9rKTCDkpw1DK4jU.jpg 1600',
        'sound-editing' => '/4j95GBKtNwlpd34DrPaD0bWMGut.jpg 1919',
    ),
    'tt0169547' => array( // American Beauty
        'actor-in-a-leading-role nm0000228' => '/6cNtINsuXolYHp6m3O2kDbL54lr.jpg 1451',
        'actress-in-a-leading-role nm0000906' => '/inA7iGdeaHJzUpFtklznh4pmuuV.jpg 2178',
        'cinematography' => '/f8ClTWKVjxrwgcpLVd5kzXyVPQG.jpg 1280',
        'directing' => '/f8ClTWKVjxrwgcpLVd5kzXyVPQG.jpg 1280',
        'film-editing' => '/mWP3aENTecloipAVM0nqj55V0W3.jpg 1466',
        'music-original-score' => '/nlPMD09iK22AdqpAbDWd5VFubXj.jpg 3840',
        'best-picture' => '/sARGXcSdC1nbjegY6aGk0eujfRP.jpg 1673',
        'writing-original-screenplay' => '/oq9lbIWX6ADa55u9RcIICCSm3nN.jpg 2541',
    ),
    'tt6266538' => array( // Vice
        'actor-in-a-leading-role nm0000288' => '/sY7ktp7FBIdmT8Glgmxiu7LHwiZ.jpg 1280',
        'actress-in-a-supporting-role nm0010736' => '/sY7ktp7FBIdmT8Glgmxiu7LHwiZ.jpg 1280',
        'makeup-and-hairstyling' => '/sY7ktp7FBIdmT8Glgmxiu7LHwiZ.jpg 1280',
    ),
    'tt0072308' => array( // The Towering Inferno
        'art-direction' => '/fLPHTlFKIiFGRogKwcD5UVHrgrk.jpg 1280',
        'cinematography' => '/uEgDkbQpflloLMVycKiONR2MEtK.jpg 1280',
        'film-editing' => '/7lf1JtUb56hcMcPlSUg4bIv9tN5.jpg 2253',
        'music-original-score' => '/uk81u60r6Giu6qIKrlWrYUbrBYO.jpg 1920',
        'music-original-song' => '/uk81u60r6Giu6qIKrlWrYUbrBYO.jpg 1920',
        'sound-mixing' => '/7lf1JtUb56hcMcPlSUg4bIv9tN5.jpg 2253',
    ),
    'tt0048356' => array( // Marty
        'actor-in-a-leading-role nm0000308' => '/3jwCewlvuiFyQkeM4plUu2usipA.jpg 1436',
        'actor-in-a-supporting-role nm0544064' => '/zhZtaNcjtc6VgV8SC4VlokiaeNt.jpg 1436',
        'actress-in-a-supporting-role nm0086198' => '/2zpDSVVuxfSJRjimdOTJSlBx8F2.jpg 1642',
        'art-direction-black-and-white' => '/ntg6UEBoHwSbI7bbJKk5rpLQIow.jpg 1641',
        'cinematography-black-and-white' => '/koDwYen6IzKIUDBCJFMEY0040H2.jpg 1639',
        'directing' => '/9OuxEOzbtFhCMTE0idPavOLpZwH.jpg 1639',
        'best-picture' => '/zhZtaNcjtc6VgV8SC4VlokiaeNt.jpg 1436',
        'writing-adapted-screenplay' => '/ij5qd8DIcbl2xw5S6xPKzpjJzy.jpg 1436',
    ),
    'tt0077362' => array( // Coming Home
        'actor-in-a-leading-role nm0000685' => '/lVqOOLVY3uOAdWyZPgUqaFPR2eC.jpg 1849',
        'actress-in-a-leading-role nm0000404' => '/qrK9MHFVpIY6fuViMZ6rAvN07fE.jpg 1849',
        'film-editing' => '/9wKPW5Vt15i8HOxZjHU0qiZoJQQ.jpg 1920',
        'best-picture' => '/mKFCNR4V3W5l39iqX6R0IkrXbN6.jpg 1849',
        'writing-original-screenplay' => '/lzS0E9yQYeve8Xy60zJ70AbrDYS.jpg 1920',
    ),
    'tt0060665' => array( // A Man for All Seasons
        'actor-in-a-leading-role nm0006890' => '/jeYMf59DQxn2p5blurX8NABZ0Ci.jpg 3840',
        'cinematography-color' => '/7G6UymcGzY7WetvoIkgrzfBxXKX.jpg 2045',
        'costume-design-color' => '/7G6UymcGzY7WetvoIkgrzfBxXKX.jpg 2045',
        'best-picture' => '/jeYMf59DQxn2p5blurX8NABZ0Ci.jpg 3840',
    ),
    'tt0089841' => array( // Prizzi's Honor
        'actor-in-a-leading-role nm0000197' => '/upkMxCHS22p9jKhoacaZ5J9jQcW.jpg 1920',
        'actor-in-a-supporting-role nm0382676' => '/2KWUR87bUjCfk5HGQCUTbpYFBnd.jpg 1920',
    ),
    'tt3659388' => array( // The Martian
        'actor-in-a-leading-role nm0000354' => '/tpJG3WPAaoe6PzmvfxGHV6Zs4QQ.jpg 2056',
        'best-picture' => '/lzMS0CI3FLQYC5EgJoWeIaEt0lm.jpg 3840',
        'visual-effects' => '/yBG2J4dMnUViwfF1crq0b7xystj.jpg 1920',
    ),
    'tt0465538' => array( // Michael Clayton
        'actor-in-a-leading-role nm0000123' => '/dujC1oKVYaZNfTU9IsulkylMPDf.jpg 1920',
        'actor-in-a-supporting-role nm0929489' => '/yGjSfRUuTTJVrRa1udDcjLPlHgh.jpg 1426',
        'actress-in-a-supporting-role nm0842770' => '/zkMlNLMCqjgdsakFyN0M9vC8CVC.jpg 2244',
        'directing' => '/x0nhvH0KVl9ukOgzb8ILU2dvWOI.jpg 1600',
        'music-original-score' => '/ckVlt79HSfP8rKSAaJ2NRokfhlz.jpg 2233',
        'best-picture' => '/iuKUqEnz3cc6MoQIyUCablZwd8W.jpg 1920',
        'writing-original-screenplay' => '/7taJdmCRsu7m3JEnBud1LpEKvd6.jpg 1280',
    ),
    'tt0140352' => array( // The Insider
        'actor-in-a-leading-role nm0000128' => '/c2fKZrEaMv4aNyEs2W9juh9OGiT.jpg 1905',
        'cinematography' => '/voub883YTrwX5ckNgUMoFQnKbQ2.jpg 1920',
        'directing' => '/32Meiz4SgjWh2xVMMLn7gvgwC3K.jpg 1988',
        'film-editing' => '/qzlRtExM4nI83iuAsWXrpVgyvDp.jpg 1920',
        'best-picture' => '/A6zKFbGvZSxzUuUpNv5NBXAmoyO.jpg 1905',
        'sound-mixing' => '/jv58i44c2Bej71doW57HJQkAUh9.jpg 1988',
        'writing-adapted-screenplay' => '/m8IG0PdZQTikmFAzn3QQ3gnu332.jpg 1920',
    ),
    'tt0099674' => array( // The Godfather, Part III
        'actor-in-a-supporting-role nm0000412' => '/hKclH9FzCjwOo1DV8ORoIUhsZfM.jpg 1920',
        'art-direction' => '/acQd6dqcmRQMGsZRbNjAi4FFcH2.jpg 3465',
        'cinematography' => '/8P7Eq8kJWefWkISfFVrdPQvJRHy.jpg 3465',
        'directing' => '/uXRDkxz8GpQJrT8hWRvsYa5nRe6.jpg 1920',
        'film-editing' => '/aUivvnLU1KWYHi5MrEECuULNJKl.jpg 1600',
        'music-original-song' => '/fkL8va8hH5PtmU1GkjPIG4uPDSV.jpg 3840',
        'best-picture' => '/iVKFy7eFFU8ZrrhGdgFvlXzBRGY.jpg 3465',
    ),
    'tt0090605' => array( // Aliens
        'actress-in-a-leading-role nm0000244' => '/uyaxTp0P9DQpbgVkqvKke1JPpfl.jpg 1920',
        'art-direction' => '/9wxGbzRzgMOZvGlYMBYGf6cMDUR.jpg 1690',
        'film-editing' => '/gY9XMUUa75dLJE33j35JNKaaRBH.jpg 1920',
        'music-original-score' => '/pTFdG1ngDdmVzNS6TqAOgrxwAZO.jpg 1920',
        'sound-mixing' => '/tMnJEVCOn8wuD95afeBSdeZqWfg.jpg 1845',
        'sound-editing' => '/tMnJEVCOn8wuD95afeBSdeZqWfg.jpg 1845',
        'visual-effects' => '/9wxGbzRzgMOZvGlYMBYGf6cMDUR.jpg 1690',
    ),
    'tt0049833' => array( // The Ten Commandments
        'art-direction-color' => '/aACEeziMm37R1ip6Qdyn9XWDDmB.jpg 3840',
        'cinematography-color' => '/nGh17Xgqb8pEtHS9Fc20AUKjtji.jpg 1294',
        'costume-design-color' => '/ixsmUhUC591L3XImQl6f9Ay93WK.jpg 1920',
        'film-editing' => '/mIHS2SbnX7AHhzwoecwsGo0s0Fr.jpg 1294',
        'sound-recording' => '/CQMSvdV37JrEL64qthE7EUIQ9L.jpg 1294',
        'visual-effects' => '/fsIFVLNxQrUKoZL9l0dsbjAmdL4.jpg 1294',
    ),
    'tt0044706' => array( // High Noon
        'actor-in-a-leading-role nm0000011' => '/1CCwNPxndN1Oz6tmEyl101dO9A3.jpg 1457',
        'directing' => '/75tAJRvvnKoR3haj7s9l7G0nuJ2.jpg 1457',
        'film-editing' => '/xT0kvGitYqWYBUGbftJkS0zQMr1.jpg 1280',
        'music-original-score' => '/tZW0kluNZtPyjapIlxeJhyftc6w.jpg 1474',
        'music-original-song' => '/bDcJALuH5fDS7W1goOBl0YysQxL.jpg 1597',
        'best-picture' => '/2UzNWWgazTq0M88AxeG3zlyfAx3.jpg 1280',
        'writing-adapted-screenplay' => '/8kQxybJGmE5dyW59wVtEOR0c9qa.jpg 2264',
    ),
    'tt0030993' => array( // You Can't Take It with You
        'cinematography' => '/voB2KPIBcKY8PtrAUFqV6tOtoil.jpg 1280',
        'directing' => '/8jtp9dA8UfbiPNkfyF0KPnQJGyC.jpg 1280',
        'film-editing' => '/lt98DCyq4BFLbxt6ncWlCvZY0oF.jpg 1280',
        'best-picture' => '/voB2KPIBcKY8PtrAUFqV6tOtoil.jpg 1280',
        'sound-recording' => '/8zEYnEv4HsdMnucOro6fTLNVO3x.jpg 1280',
        'writing-adapted-screenplay' => '/aQrUofkW96Zwma8zDpGIiLW7iLi.jpg 1280',
    ),
    'tt1825683' => array( // Black Panther
        'costume-design' => '/6QigJxMngVR6VuYpkn4Y5VaplCo.jpg 2560',
        'music-original-score' => '/mjVIlewPMlmTR6PCggsasmaMcac.jpg 3840',
        'music-original-song' => '/mjVIlewPMlmTR6PCggsasmaMcac.jpg 3840',
        'art-direction' => '/bLwHWV09XY1NyyI4aIWwuXa1Mr4.jpg 2400',
        'sound-editing' => '/6QigJxMngVR6VuYpkn4Y5VaplCo.jpg 2560',
        'sound-mixing' => '/33WYzOi9kuLGLL9YNDLm8ZJUWeE.jpg 3840',
    ),
    'tt0112431' => array( // Babe
        'actor-in-a-supporting-role nm0000342' => '/5en0xsceeG0kLTAwb5M4iTfm39p.jpg 2874',
        'art-direction' => '/tV1iwstddBnOlJveK2ddKuKcRs4.jpg 2892',
        'directing' => '/h7ISaImn7kTnjrYZj61Mh94EqF3.jpg 3270',
        'film-editing' => '/31BwVRURvaojsw1aPz4ZuP6NQ3s.jpg 2838',
        'best-picture' => '/7YmDNLvC2yC10n0WP4gQ6LNoE0n.jpg 2864',
        'visual-effects' => '/31BwVRURvaojsw1aPz4ZuP6NQ3s.jpg 2838',
        'writing-adapted-screenplay' => '/savax0bxazO8InEJSpZWHwPesy0.jpg 3299',
    ),
    'tt0096438' => array( // Who Framed Roger Rabbit
        'art-direction' => '/pK01OD00hR1fd2fHpRr3kaMXP8T.jpg 3840',
        'cinematography' => '/va2vlu2Txk0FAGvckNsdc0zfuRA.jpg 1920',
        'film-editing' => '/dqxcrnaDQy1xGlJdo6fsu6q41V.jpg 1920',
        'sound-mixing' => '/gSToqLilUiB8n1dShGJyW7ptKwE.jpg 1920',
        'sound-editing' => '/gSToqLilUiB8n1dShGJyW7ptKwE.jpg 1920',
        'visual-effects' => '/zSRgcVp75pINCxiEnJR9Up1mXDo.jpg 1920',
        'special-achievement-award' => '/dqxcrnaDQy1xGlJdo6fsu6q41V.jpg 1920',
    ),
    'tt0045061' => array( // The Quiet Man
        'actor-in-a-supporting-role nm0572142' => '/ezUq9jm9U6jV7RHfaD30SW2j7BN.jpg 2048',
        'art-direction-color' => '/x67V2BApRy3XURCh6jccMT2GbIO.jpg 1362',
        'cinematography-color' => '/kbuvp6CSNbjLpTzzxEViza862Tn.jpg 1300',
        'directing' => '/wSllbeaKFJ2ezlRRo49sf3zLCVu.jpg 1280',
        'best-picture' => '/wLzw9skMfFb7UnTmIMdNcos8b3k.jpg 1478',
        'sound-recording' => '/hVCfKyQLgEyYynGEhT3iQzwGC2N.jpg 1488',
        'writing-adapted-screenplay' => '/dgNNV5Wido4iyHJ3mBOXU1bYH8m.jpg 2048',
    ),
    'tt0118799' => array( // Life Is Beautiful
        'actor-in-a-leading-role nm0000905' => '/r3XyIsh9nYW7v9Qt51NZ55J3jxQ.jpg 3700',
        'directing' => '/4G3V64uM9ZdxWOWozJMGPr5Mrwn.jpg 3690',
        'film-editing' => '/zKxoWuWnmO7rLBhqOfM2RxAMfpC.jpg 1814',
        'international-feature-film' => '/l5sIjKBTXp7rhfALluUtET396yQ.jpg 3680',
        'music-original-score' => '/uPhy27HEw7OKNY9DGh1ddNMC9MR.jpg 3698',
        'writing-original-screenplay' => '/r3XyIsh9nYW7v9Qt51NZ55J3jxQ.jpg 3700',
    ),
    'tt0053580' => array( // The Alamo
        'cinematography-color' => '/zkLoJXF1v0fWXY1AVicQyzS07bk.jpg 1280',
        'sound-mixing' => '/zkLoJXF1v0fWXY1AVicQyzS07bk.jpg 1280',
    ),
    'tt0449467' => array( // Babel
        'actress-in-a-supporting-role nm0452860' => '/o4prRheJqkQwDq7eSWbFmI728Re.jpg 3840',
        'directing' => '/dRk3A06MAZBud6RhAVgiMSbl4SB.jpg 1280',
        'film-editing' => '/i5j2EBVL72bYpwSDXQ83ke6R53C.jpg 3840',
        'music-original-score' => '/5DrMFs58CM4OepAxIof0f0psEmQ.jpg 3840',
        'best-picture' => '/nIcOdvznggDWL4jAvrrUXrv2CVu.jpg 3840',
        'writing-original-screenplay' => '/1Eybk0TiIkWUo4kNhdoF6wOFAsc.jpg 3840',
    ),
    'tt0082158' => array( // Chariots of Fire
        'costume-design' => '/o1thfiQAAydZDYadyZZW4ULCdGQ.jpg 1920',
        'directing' => '/tuzNENzGWMsW8D186TvVaa2B0U1.jpg 1920',
        'film-editing' => '/lcQAZg4wiJwhxYrOZOIP4OaT2Xe.jpg 1920',
        'music-original-score' => '/ffx1tIwvEin8S8X5J0X2WYZUYTp.jpg 1920',
        'best-picture' => '/ffx1tIwvEin8S8X5J0X2WYZUYTp.jpg 1920',
        'writing-original-screenplay' => '/lcQAZg4wiJwhxYrOZOIP4OaT2Xe.jpg 1920',
    ),
    'tt0060491' => array( // Hawaii
        'cinematography-color' => '/kl2HNJRlHwZLSSSr1Ms1SGTMfWU.jpg 2048',
        'costume-design-color' => '/7aP7HgoG8Bngr6NQCvi9uBQs7KM.jpg 2048',
        'music-original-score' => '/nvJ0GwvYXIg83p2JMtKsJirKe2V.jpg 1920',
        'music-original-song' => '/rlQ6eLnj4VKXIOGJuAuNtYh4Hxq.jpg 1920',
        'sound-mixing' => '/kpmlCS9EM6CMtND5uqPgqItkjYM.jpg 2048',
    ),
    'tt0159365' => array( // Cold Mountain
        'actress-in-a-supporting-role nm0000250' => '/gSYtHsQFohyB20KAVF4xvtkQUwu.jpg 1280',
        'music-original-song nm0122439' => '/f0L6OfuuWEK3V1KPzjfezqbxiFK.jpg 1280',
    ),
    'tt0091530' => array( // The Mission
        'art-direction' => '/yzB71JIzINsRIcjl32DHGVRBJWD.jpg 1788',
        'cinematography' => '/w9peQasghh6DFWmWelLWOUdqsQA.jpg 1936',
    ),
    'tt0058213' => array( // Hush...Hush, Sweet Charlotte
        'cinematography-black-and-white' => '/cP4wYnLBPVXT74olf2lo4F0YjPA.jpg 2080',
        'film-editing' => '/25M3pBtF3ndUEQNe91zzTJNW5Ca.jpg 1842',
        'music-original-song' => '/xF7mUwQbfA9Us9j9dRDQNBLHmiY.jpg 2080',
        'actress-in-a-supporting-role' => '/xF7mUwQbfA9Us9j9dRDQNBLHmiY.jpg 2080',
    ),
    'tt0102713' => array( // The Prince of Tides
        'art-direction' => '/lDYAe8A0aCSgwb9WZW7P5jfsl1F.jpg 1920',
        'music-original-score' => '/lDYAe8A0aCSgwb9WZW7P5jfsl1F.jpg 1920',
    ),
    'tt4034228' => array( // Manchester by the Sea
        'actor-in-a-leading-role nm0000729' => '/hvoH9On0ui6kAoTFHOXyuOVhKp9.jpg 3840',
        'directing' => '/vONm7vk3PwCL2fIhqdLI6rAQj6n.jpg 3840',
        'best-picture' => '/eyEkq0hsfOwhYRylMBUszmDBN54.jpg 3840',
        'writing-original-screenplay' => '/vONm7vk3PwCL2fIhqdLI6rAQj6n.jpg 3840',
    ),
    'tt3281548' => array( // Little Women
        'costume-design' => '/vjaUnRFSZm5mFLUDs5hPqbFA32J.jpg 1844',
        'best-picture' => '/vjaUnRFSZm5mFLUDs5hPqbFA32J.jpg 1844',
    ),
    'tt2402927' => array( // Carol
        'actress-in-a-leading-role nm0000949' => '/2zTzHo1LDvzX6VeiWxjh9PF09U2.jpg 2358',
        'actress-in-a-supporting-role nm1913734' => '/31TxagpqW2MgqB4H5PYLhcku6s3.jpg 1300',
        'cinematography' => '/qA94EP6M5ON1EpLrQiJEWfsQa6M.jpg 1824',
        'costume-design' => '/gugcacFLhPrWwcrjUbuo98gqXpd.jpg 1824',
        'music-original-score' => '/yoIFcP01dix9Mhkv6sTMuTxejlv.jpg 1809',
        'writing-adapted-screenplay' => '/l3WlF2FG78pV80i2mC6WCG4UBdO.jpg 1300',
    ),
    'tt1745960' => array( // Top Gun: Maverick
        'film-editing' => '/b36BLW00XyHijrqcpevkTqDWOkt.jpg 2048',
        'music-original-song' => '/iAbOct7YmhhR10E6kAECd7dtQQP.jpg 3840',
        'best-picture' => '/ryFiFTRVOUkuVgHShDYMgQFZL8f.jpg 1891',
        'sound-mixing' => '/1UaQCuIILFCq68PaWANufSfXV9i.jpg 1891',
        'visual-effects' => '/oLG3AfSYZQywubuNkU3Rtz7VcXF.jpg 1891',
        'writing-adapted-screenplay' => '/uNOttb1gGzEPg280Sza3rdC2hxZ.jpg 3840',
    ),
    'tt1542344' => array( // 127 Hours
        'actor-in-a-leading-role nm0290556' => '/19eDUOnJMDgfTEIRe7WDjCnKBJa.jpg 2631',
        'film-editing' => '/em1t4K8S3WRZcdJnQvnUAS4ChT9.jpg 1920',
        'music-original-score' => '/hFzf7zfrate2ObTBNJcaTdqRiJu.jpg 1849',
        'music-original-song' => '/dIhbwkkfI9zUJ9J9lRKaGEJbm5j.jpg 1848',
        'best-picture' => '/iqRjF882L4pwTdWCVCHZfMfgNmp.jpg 1365',
        'writing-adapted-screenplay' => '/tge2zRpzoW7sdSFUyUJPcKeUjDI.jpg 1849',
    ),
    'tt0457430' => array( // Pan's Labyrinth
        'art-direction' => '/qZkzhoYmX58b4xjew7hvsN1swul.jpg 1920',
        'cinematography' => '/hdkNDIcxkedbr0WgZLomwThKNiI.jpg 1920',
        'makeup-and-hairstyling' => '/xIhWOLB49laP0RRT28pdDG9ktWR.jpg 3840',
        'music-original-score' => '/tzc5XLZbRspWvIHjgbUo9CBDakB.jpg 1920',
        'writing-original-screenplay' => '/9m9DFw6MH7tTmk3SlfviW1Cqnvd.jpg 1845',
    ),
    'tt0167404' => array( // The Sixth Sense
        'actor-in-a-supporting-role nm0005286' => '/6n6P08eMOlnUwc7BW2LAm7hcCrG.jpg 3840',
        'actress-in-a-supporting-role nm0001057' => '/8LbyD2WbrGSVjyYfrPJPGUvsIL.jpg 1844',
        'directing' => '/egj93HcDT9qC5dmGH5c1XjMPg7O.jpg 3840',
        'film-editing' => '/58F3l5y7Vh6yxCOXX59PRDXF9o6.jpg 3840',
        'best-picture' => '/c3lANvhRHJtTkzAHyUDndgllTs8.jpg 3840',
        'writing-original-screenplay' => '/pppaQhBIW2CJHteDrtUP2PX2Ha5.jpg 3840',
    ),
    'tt0167261' => array( // The Lord of the Rings: The Two Towers
        'art-direction' => '/sFB2g6svd5tzHKAIabokg3LyHB7.jpg 2844',
        'film-editing' => '/7uHrDE4g4pUBlRJmu07iCEQkvZR.jpg 2844',
        'best-picture' => '/oR0JRhH9QFlTLXCyB2nUFQ02XVv.jpg 2844',
        'sound-mixing' => '/klQMtFdqLmPJHZt8hwIAKgcAWh5.jpg 2844',
        'sound-editing' => '/7uHrDE4g4pUBlRJmu07iCEQkvZR.jpg 2844',
        'visual-effects' => '/oR0JRhH9QFlTLXCyB2nUFQ02XVv.jpg 2844',
    ),
    'tt5776858' => array( // Phantom Thread
        'actor-in-a-leading-role nm0000358' => '/2GjyR3g0cuv6z0R73dekLfeiDt4.jpg 1920',
        'costume-design' => '/9boWmnVNyUHkoWHyzchOv6rs8w0.jpg 3840',
        'directing' => '/7zMoWRXKRRVbsgCZKJuo444iRSY.jpg 1600',
        'music-original-score' => '/frRcPSJ2blrYs8BQ0ohlGcw8wVd.jpg 1776',
        'best-picture' => '/r0vzXidVqrWAI1JhvptVE5UgRhY.jpg 1920',
    ),
    'tt2584384' => array( // Jojo Rabbit
        'costume-design' => '/wNgIHZR4EStYSQXjYvfChFStsTf.jpg 1846',
        'film-editing' => '/n94ZYtHpcMTkhPVYfyH8HovNdAd.jpg 1846',
        'best-picture' => '/5P9QW8qBMrJUNkjrDjP3kXvVhiR.jpg 1846',
        'art-direction' => '/x6afETYx7xekeuleJLt4vYUumqX.jpg 1846',
        'writing-adapted-screenplay' => '/7olrnvlZsAtbqKonYrnJtd8DAIN.jpg 1846',
    ),
    'tt1821549' => array( // Nebraska
        'actor-in-a-leading-role nm0001136' => '/t8S2MxN9TVJKIDaOn4TXs90wQDN.jpg 3812',
        'cinematography' => '/t8S2MxN9TVJKIDaOn4TXs90wQDN.jpg 3812',
    ),
    'tt0103064' => array( // Terminator 2: Judgment Day
        'cinematography' => '/diynPY0YqR4NDVvy3vBliTEaDVC.jpg 1916',
        'film-editing' => '/apCZ8vbXIeIAgpwT68mBpclp0jT.jpg 1920',
        'makeup-and-hairstyling' => '/uZvHKRmNpeQSNrZ8W9qzvWG0dhr.jpg 2840',
        'sound-mixing' => '/r3dTeptkDbYh7zqJv9EnlQnSVyc.jpg 2840',
        'sound-editing' => '/j2CJOFGJJFTcUbNY2C8I26uwVyd.jpg 2856',
        'visual-effects' => '/A9LZewcLw1QwXKftU5XKa7IsAfo.jpg 1920',
    ),
    'tt0047522' => array( // A Star Is Born
        'actor-in-a-leading-role nm0000051' => '/7uxgonbbbClgWMsgW3kSsw0D5xX.jpg 1340',
        'actress-in-a-leading-role nm0000023' => '/oLBUzl9Zs2D4b2SoNB7i09aqtPX.jpg 1340',
        'art-direction-color' => '/vSpQLmVqTAGT24X4fCuanoX5z8S.jpg 1340',
        'costume-design-color' => '/gX0qKPxdmAvz1ko8Ix6mpuSyazM.jpg 1340',
        'music-original-song' => '/itS7pYHDVO23J1mVu2wpqpTBQfw.jpg 1340',
        'music-original-song-score-or-adaptation-score' => '/A05J3pv0ucRqw4EzUvXM1SCkzvU.jpg 1340',
    ),
    'tt7349662' => array( // BlacKkKlansman
        'directing' => '/hw9i42xtjtPfstNieBZYjVcQlzy.jpg 3840',
        'film-editing' => '/qYQZeGKCJ8aztPMJ5ZbpLipqaLP.jpg 3840',
        'music-original-score' => '/bERY0rGa0CtugLs4wvHIHq7YHtP.jpg 3840',
        'best-picture' => '/hCWn3NDEUORkc6sv1qyhMxxI9vc.jpg 3840',
        'writing-adapted-screenplay' => '/78Sz6e9Y5w5cw10A5e1csU5BUUB.jpg 3840',
    ),
    'tt0093565' => array( // Moonstruck
        'actor-in-a-supporting-role nm0306696' => '/phAeTsWKiEpw8vIhQeqNo0RF2qp.jpg 1842',
        'actress-in-a-supporting-role nm0001156' => '/l3c4TegIfEaH9PM1kaLQjxdv6aE.jpg 3000',
        'directing' => '/hKuDXS6qRtrZNyBv1RGOGMxrQ3v.jpg 1842',
        'best-picture' => '/fLZJez9QJRK5YuWkKuffcJC5QX2.jpg 3000',
        'writing-original-screenplay' => '/1CL2sCvImYsxTVBdj8HjRjFbTgo.jpg 3000',
        'actress-in-a-leading-role' => '/wnqeELVKIsNRLUHDlqvRW03rTyy.jpg 1842',
    ),
    'tt0092965' => array( // Empire of the Sun
        'art-direction' => '/aqjgxhkRURSv8FT2ubb40da5WUl.jpg 1920',
        'cinematography' => '/3DlkupTbx51kUj2egOUCwl0WAWY.jpg 1920',
        'costume-design' => '/emGw94fRodW1HR2oUtbBmUvnRaJ.jpg 1920',
        'film-editing' => '/dJ3eZNh1mSrgL8HUmubAZSysB3m.jpg 1920',
        'music-original-score' => '/fDM8PelE3uaCzUmROMWgdeFAFP2.jpg 1920',
        'sound-mixing' => '/cZJX4Pi9nGiAQGpjl21xmlDzsi.jpg 1920',
    ),
    'tt0054331' => array( // Spartacus
        'art-direction-color' => '/82SyeARpO7FrNaeBvjUGKKnLetl.jpg 1280',
        'cinematography-color' => '/ssr5cQM3YiaEYePZeORhmqhskfe.jpg 2297',
        'costume-design-color' => '/fvR46dtV2EAk29XgeducrVeACKc.jpg 1457',
        'film-editing' => '/dtguYwXTesMUImK9fwSt0SQJxl2.jpg 1920',
        'music-original-score' => '/kcJX5gfWFwB7togpg1TodfRR99S.jpg 1280',
        'actor-in-a-supporting-role' => '/xP2T8STvYFYsuutePhBonKczTLW.jpg 1600',
    ),
    'tt0120679' => array( // Frida
        'actress-in-a-leading-role nm0000161' => '/wAq5qwqyYFhRVc8o3hVlO1iaO0j.jpg 1280',
        'art-direction' => '/n06POz5xQRRcxERzX4XdIc5bUmF.jpg 2000',
        'makeup-and-hairstyling' => '/6Hn4wQY37oldJj58RTNMYLshRCO.jpg 2000',
        'music-original-score' => '/wAq5qwqyYFhRVc8o3hVlO1iaO0j.jpg 1280',
    ),
    'tt0375679' => array( // Crash
        'actor-in-a-supporting-role nm0000369' => '/3VoMC9AKHFv0tYyPTxlD3yKZfCg.jpg 2560',
        'directing' => '/fJ3gAkLcnRZ1Hu0HE5O55WLsaTE.jpg 1920',
        'film-editing' => '/fJ3gAkLcnRZ1Hu0HE5O55WLsaTE.jpg 1920',
        'music-original-song' => '/z7XwuSQ1sAnBcG1mjyryIwXSlL5.jpg 1920',
        'best-picture' => '/z7XwuSQ1sAnBcG1mjyryIwXSlL5.jpg 1920',
        'writing-original-screenplay' => '/z7XwuSQ1sAnBcG1mjyryIwXSlL5.jpg 1920',
    ),
    'tt0057193' => array( // It's a Mad, Mad, Mad, Mad World
        'cinematography-color' => '/uHFmiQTK7EVCqih9i4vz5ZxIOZb.jpg 1920',
        'film-editing' => '/xoje3RoHs6kXXVVb3iuGQROInrh.jpg 1920',
        'music-original-score' => '/xDto6l2PqwyAHRwIqbm6g0w3Exw.jpg 1920',
        'music-original-song' => '/xDto6l2PqwyAHRwIqbm6g0w3Exw.jpg 1920',
        'sound-mixing' => '/qBVoP8QHPCqIfY17v2NGJ54pT7j.jpg 1920',
        'sound-editing' => '/oNbg2L3OD5SqWQLncMGnfYjccqS.jpg 1920',
    ),
    'tt0929632' => array( // Precious: Based on the Novel 'Push' by Sapphire
        'actress-in-a-leading-role nm2829737' => '/tdf8rziI4TVZE1qIJ2gEo2vJHal.jpg 1280',
        'actress-in-a-supporting-role nm0594898' => '/gn6BQS1I2Lra74eofc02FDwcYwQ.jpg 2560',
        'film-editing' => '/gn6BQS1I2Lra74eofc02FDwcYwQ.jpg 2560',
        'writing-adapted-screenplay' => '/tdf8rziI4TVZE1qIJ2gEo2vJHal.jpg 1280',
    ),
    'tt0096463' => array( // Working Girl
        'actress-in-a-supporting-role nm0000244' => '/quDj37wTPHNaXkCmC23PEmaLMSY.jpg 1920',
        'music-original-song' => '/quDj37wTPHNaXkCmC23PEmaLMSY.jpg 1920',
    ),
    'tt0081283' => array( // Ordinary People
        'actor-in-a-supporting-role nm0000459' => '/mmRY0ZtKtK3lP5TYmI2jDC4EpZa.jpg 1920',
        'actress-in-a-leading-role nm0001546' => '/x678jF9g7mfcD1cDxIUl16aPP1q.jpg 1920',
        'directing' => '/x678jF9g7mfcD1cDxIUl16aPP1q.jpg 1920',
        'best-picture' => '/x678jF9g7mfcD1cDxIUl16aPP1q.jpg 1920',
        'writing-adapted-screenplay' => '/x678jF9g7mfcD1cDxIUl16aPP1q.jpg 1920',
    ),
    'tt0084434' => array( // An Officer and a Gentleman
        'actor-in-a-supporting-role nm0001283' => '/e6h1AkPSGA8zdETYXOUIF3yYHGX.jpg 1920',
        'actress-in-a-leading-role nm0000700' => '/jFEMlkTAoAsI9tWCWucu0cvJhjQ.jpg 2980',
        'film-editing' => '/8jr2d9r1H7KqZpFlkkODoqmo8P5.jpg 2972',
        'music-original-score' => '/dzv0shJzi1RTjrVyxVuJ26Ogdj1.jpg 1920',
        'music-original-song' => '/dzv0shJzi1RTjrVyxVuJ26Ogdj1.jpg 1920',
        'writing-original-screenplay' => '/9xEIA73EhWH8iVoFCI0oBC4yk3n.jpg 2969',
    ),
    'tt7160372' => array( // The Zone of Interest
        'directing' => '/uVC3IUNt2axCqPsO0Qaper2LPOG.jpg 1920',
        'international-feature-film' => '/zA4sQNuZc4WcZtnbwE5xe5sy9jC.jpg 1920',
        'best-picture' => '/pnTSOKcYnvdpQNQElAtJM1rWOxH.jpg 1920',
        'sound-mixing' => '/85Zlhggt7iYkGgW4UDwWv9i5Eyi.jpg 1920',
        'writing-adapted-screenplay' => '/ny5Uz8VvjOEdkmLVtp36snp6ZvB.jpg 1920',
    ),
    'tt4925292' => array( // Lady Bird
        'actress-in-a-leading-role nm1519680' => '/qnONhhJoFKxCXZDHv5JMoKMhNYb.jpg 2732',
        'directing' => '/pcWxKfFNCznTKYy0E8M9nG1cwL4.jpg 2727',
        'best-picture' => '/oEU5BMKWEqU1oxfYK38YgphoNvy.jpg 3840',
        'writing-original-screenplay' => '/iqcWJv6AEaNII1uFqWwkmSBPIMU.jpg 1842',
    ),
    'tt2488496' => array( // Star Wars: The Force Awakens
        'film-editing' => '/6C31SclBOblC78Ckh7ZPkN3uVb9.jpg 3840',
        'music-original-score' => '/c55GiHJnRKPzTa3XApJuidDijm8.jpg 1280',
        'sound-editing' => '/xhkH5EjYRvyQx0SqFiOvGgXUNlk.jpg 3840',
        'sound-mixing' => '/y7rcGFJdPlcxWnDGLsQHivjP6xo.jpg 1920',
        'visual-effects' => '/9jnGp2e80OcIamFq1vgMZOZWxzI.jpg 1920',
    ),
    'tt1798709' => array( // Her
        'music-original-score' => '/1YnZchmaGc8dchgRPDpR1KGrixA.jpg 1920',
        'music-original-song' => '/zxttikp0SNEtF4vWsg70Vs6McFi.jpg 1920',
        'best-picture' => '/bzAadKCLW4xAxtOhjIEC4UNmd2q.jpg 1920',
        'art-direction' => '/46BvG3Acv8mvcH7kDCaPsv59tuQ.jpg 1920',
        'writing-original-screenplay' => '/1YnZchmaGc8dchgRPDpR1KGrixA.jpg 1920',
    ),
    'tt1790885' => array( // Zero Dark Thirty
        'actress-in-a-leading-role nm1567113' => '/2rZmE314ZnjB5mv1vsRb3H5mzzP.jpg 1840',
        'film-editing' => '/Twdj43TnJlW4hFKVvYNy9i6I5F.jpg 1280',
        'sound-editing' => '/lDdgPNLZa8FYDVen8Nc0oM7sxDg.jpg 1920',
        'writing-original-screenplay' => '/5xjIrFVFC2GqsY84zTmFKfI2a4B.jpg 1844',
    ),
    'tt1727824' => array( // Bohemian Rhapsody
        'actor-in-a-leading-role nm1785339' => '/jNUpYq2jRSwQM89vST9yQZelMSu.jpg 3627',
        'film-editing' => '/jNUpYq2jRSwQM89vST9yQZelMSu.jpg 3627',
        'sound-editing' => '/q2smU8jc0X7Zti48ueexsbdiGXl.jpg 1920',
        'sound-mixing' => '/q2smU8jc0X7Zti48ueexsbdiGXl.jpg 1920',
    ),
    'tt17009710' => array( // Anatomy of a Fall
        'actress-in-a-leading-role nm1197689' => '/bC6fpaTIg7s2F3SU0S823zdM3P.jpg 3840',
        'directing' => '/wnCiwEQc7gZnItX9gPbt1RcYfzF.jpg 1800',
        'film-editing' => '/jn5UxJZligF9EqUq9DA3jDCT9pb.jpg 3840',
        'best-picture' => '/kszooR7v1TLFM4pzx6IkKq2jDAN.jpg 3840',
        'writing-original-screenplay' => '/zI4qu6vkC5jKcbQDMKgGKVP05gp.jpg 1803',
    ),
    'tt1568346' => array( // The Girl with the Dragon Tattoo
        'actress-in-a-leading-role nm1913734' => '/oVlIQZRpQ0AFsEAjqFylpEuqTo5.jpg 1280',
        'cinematography' => '/3M1qKpTBSxABMMddmexgXyK9NEm.jpg 1420',
        'film-editing' => '/rxbeGrCMDhR3nD3G8JsGeXFPeBD.jpg 1420',
        'sound-editing' => '/rxbeGrCMDhR3nD3G8JsGeXFPeBD.jpg 1420',
        'sound-mixing' => '/dbpxTUApZOzdmGzuOTbP3KezVTa.jpg 1677',
    ),
    'tt15239678' => array( // Dune: Part Two
        'cinematography' => '/WZCfWFlKnGKZy9Bdf1rdEQDGkc.jpg 3840',
        'best-picture' => '/rRBD8ORo9y34tYkAQJVbn4Ml6tu.jpg 3598',
        'art-direction' => '/6RgKyGnXPfVqbJQzX3AkvHhXFsq.jpg 1909',
        'sound-mixing' => '/rRBD8ORo9y34tYkAQJVbn4Ml6tu.jpg 3598',
        'visual-effects' => '/wauiyiVXpdvTvt2CzdSWbYlbaE3.jpg 3840',
    ),
    'tt0816692' => array( // Interstellar
        'music-original-score' => '/eoUBU7AzwtgpKjDNp4N0hn75AqT.jpg 1920',
        'art-direction' => '/Ab9eQH5O3VCTQjJsQghxjYOkfMp.jpg 1920',
        'sound-editing' => '/qtVS7HCnlfsCzV4GXxzkiwI0rMO.jpg 1920',
        'sound-mixing' => '/8sNiAPPYU14PUepFNeSNGUTiHW.jpg 3840',
        'visual-effects' => '/pbrkL804c8yAv3zBZR4QPEafpAR.jpg 1920',
    ),
    'tt0435761' => array( // Toy Story 3
        'animated-feature-film' => '/30XtJdtoI290oo5H9Zt9hG9dYoD.jpg 3840',
        'music-original-song' => '/zz1mS1itLl43k6CCf9SQOU0a1Z0.jpg 3840',
        'best-picture' => '/ufv62umvpseAPGBvByz0gPbUObj.jpg 2144',
        'sound-editing' => '/csDxOOSjfcJNNRo4ma8ltVynELV.jpg 3440',
        'writing-adapted-screenplay' => '/pKIdyoFhD7IRjdA4X881fEuo4uK.jpg 1920',
    ),
    'tt0195685' => array( // Erin Brockovich
        'actor-in-a-supporting-role nm0001215' => '/iJCyZ0WsdqI6U2AwFtzuqhBM026.jpg 1282',
        'actress-in-a-leading-role nm0000210' => '/sqtWxWBmwkNJzV34y6O58ZPhcgb.jpg 1920',
        'directing' => '/wasm8RadJRYxclGI7bJW5hM6j9X.jpg 1282',
        'best-picture' => '/6ArWxHiEoa8NZtVg1dmaNtZ3YXw.jpg 1920',
        'writing-original-screenplay' => '/cAJcXx4BiQhAM8db4Zn2Wmbe6B7.jpg 1282',
    ),
    'tt0134119' => array( // The Talented Mr. Ripley
        'art-direction' => '/eiDwiVvNFujUzBOpSIiKIiYRrnT.jpg 1920',
        'costume-design' => '/A47aVUCRsQ8tde61xLBUCQmlRZD.jpg 1280',
        'music-original-score' => '/iHbm1C1TDf8jeFQDXJAXdFeCSV3.jpg 1280',
        'writing-adapted-screenplay' => '/83RVLNtR4sqFAzLkwix9ihWBD5O.jpg 1920',
    ),
    'tt0075686' => array( // Annie Hall
        'actor-in-a-leading-role nm0000095' => '/u9cscELpsF5zJq2oapDA4gtjT66.jpg 1390',
        'actress-in-a-leading-role nm0000473' => '/4Q2HGxNsegPVvyhXQOdXtODmwDc.jpg 1845',
        'directing' => '/fjI5TS0x3p8WjJLtM24X0Ad3Rmr.jpg 1849',
        'best-picture' => '/fjI5TS0x3p8WjJLtM24X0Ad3Rmr.jpg 1849',
        'writing-original-screenplay' => '/3rytSjzwuWS0ZUn6xwUHUAL1gbP.jpg 1849',
    ),
    'tt1074638' => array( // Skyfall
        'cinematography' => '/A5WOrWu0L6GhFLpf8zmwa8aZCN3.jpg 1426',
        'music-original-score' => '/pR4DD2Jjh5uXjzMJQMquJXhVmAk.jpg 1423',
        'music-original-song' => '/jdq7OCti2W1N4wimTWAXYjRntM0.jpg 1426',
        'sound-editing' => '/A5WOrWu0L6GhFLpf8zmwa8aZCN3.jpg 1426',
        'sound-mixing' => '/oQWcS1NnjdnPOvS6tpohjYZX3vQ.jpg 1420',
    ),
    'tt0918927' => array( // Doubt
        'actor-in-a-supporting-role nm0000450' => '/aQFRzgPzjjtFmhNXuZMoFNugLeG.jpg 1280',
        'actress-in-a-leading-role nm0000658' => '/2rlyW9hW6gAdc7E43kte6CGy6hx.jpg 1838',
        'actress-in-a-supporting-role nm0010736' => '/eBqr8DdOxlgWdMlXZZg32P13Hrx.jpg 1845',
        'writing-adapted-screenplay' => '/aDUXbwtEozUu1WzLp6DwfxIkMuO.jpg 1920',
    ),
    'tt0247425' => array( // In the Bedroom
        'actress-in-a-leading-role nm0000651' => '/hQpxoADKZhu2DLnRIR0uNMhQdaZ.jpg 3840',
        'actress-in-a-supporting-role nm0000673' => '/gnQZILMJI2lZb1JrOL5S7n3JFKU.jpg 1426',
        'best-picture' => '/pDZ8r5HRfyp9jG5dq2ruK9cyXob.jpg 3840',
    ),
    'tt0076095' => array( // The Goodbye Girl
        'actor-in-a-leading-role nm0000377' => '/y1ABmSoNmjebykXcKgLoXcY3Ppe.jpg 1920',
        'actress-in-a-leading-role nm0556850' => '/9JtfGXmJrYjXjMvnBlsDC8bCV6k.jpg 1920',
        'best-picture' => '/enwfejJxoYA9NhddEcSANnY2LzK.jpg 1920',
        'writing-original-screenplay' => '/ePa5YLz4hRBEjAG2mU3SWK5lE1e.jpg 1920',
    ),
    'tt0057251' => array( // Lilies of the Field
        'actor-in-a-leading-role nm0001627' => '/fa69iR52rwb3gNjR1t4uPlRVyXf.jpg 1792',
        'actress-in-a-supporting-role nm0803785' => '/uPXGdgiTRtHh2KXOsdtK4ir7byf.jpg 1792',
        'cinematography-black-and-white' => '/xUlHCK1tQPhhXOlj8iZEZN34rAZ.jpg 1792',
        'best-picture' => '/qjmEhHY0zQoyzMuWMzGQkXM47yN.jpg 1792',
        'writing-adapted-screenplay' => '/4gdYPu7uq4GDruxMpMR2ERoL677.jpg 1792',
    ),
    'tt0060086' => array( // Alfie
        'music-original-song' => '/9EMm5Fe8hKRuMv1l3T3jTPp43db.jpg 1444',
        'best-picture' => '/vdmY45yLosRNciRYl3v3uuxu9t9.jpg 2056',
    ),
    'tt0796366' => array( // Star Trek
        'makeup-and-hairstyling' => '/zJCJ183MUep07xuck3Q4rnjaiCU.jpg 1422',
        'sound-mixing' => '/1W9FLlpgEDMhHUKKh2swX4ZK3db.jpg 1280',
        'sound-editing' => '/5RSJLvjCOUBrgdpKa9B8ksGU9QU.jpg 1920',
        'visual-effects' => '/hqzIuGbwAYMKljhoXwtFFfOrg1J.jpg 1920',
    ),
    'tt26581740' => array( // Weapons
        'actress-in-a-supporting-role' => '/LQEschgEJpzkQg4VJ0DLLtUOMb.jpg 2858',
    ),
    'tt5052448' => array( // Get Out
        'actor-in-a-leading-role nm2257207' => '/akFVClX61xEHs8WNlQ4lQOP4hyF.jpg 1777',
        'directing' => '/jiNP4Vlqdf8A1SgDS2bz5Y8F3PK.jpg 1291',
        'best-picture' => '/aVyJnGubW0OBvqmqVg2z2wCuEsn.jpg 1920',
        'writing-original-screenplay' => '/vaVTSn7f7AkzgEoch5DalrIQ5OV.jpg 1422',
    ),
    'tt0206634' => array( // Children of Men
        'cinematography' => '/bUlqhiSz0EZJUHjMwLUYVRPGOEf.jpg 1853',
        'film-editing' => '/fvIEitirpuTVrtrqO0DvpnbOX23.jpg 1842',
        'writing-adapted-screenplay' => '/7cW7zHpDdl9fgaRXI5qAglV247P.jpg 1848',
    ),
    'tt3397884' => array( // Sicario
        'cinematography' => '/7D4fQFk9NeJ36U0n5cpmEITZTdL.jpg 1358',
        'music-original-score' => '/yIv6oVRyNNt09n6M3ky7DT10M4Z.jpg 1445',
        'sound-editing' => '/8qRfgcEAbZDEXI1joiYhdDVVnGn.jpg 3840',
    ),
    'tt1560747' => array( // The Master
        'actor-in-a-leading-role nm0001618' => '/zZVV3jQUfYpdKxtgJ8Wihd20MqC.jpg 2733',
        'actor-in-a-supporting-role nm0000450' => '/cyMisMbHYZqm41WE7BYoMC4p9iP.jpg 3540',
        'actress-in-a-supporting-role nm0010736' => '/l5bIk5cpJBl10A7lzz9pS90UANR.jpg 2000',
    ),
    'tt7322224' => array( // Triangle of Sadness
        'directing' => '/raxZjGemtmLio1EqnWQBP3PKZ8o.jpg 1600',
        'writing-original-screenplay' => '/93b9YDATlzzOjc6e2rgMm5TqBqM.jpg 1422',
    ),
    'tt0407304' => array( // War of the Worlds
        'sound-editing' => '/6awrY87cKKskh1LItf9UYJ20h21.jpg 2096',
        'sound-mixing' => '/nL5CGKS9EgW61ncNij64HP3Bwbp.jpg 2096',
        'visual-effects' => '/pp3f9aEWjgsdP0uY2Al7yEhmRN8.jpg 1280',
    ),
    'tt0369339' => array( // Collateral
        'actor-in-a-supporting-role nm0004937' => '/r7q4ZgWuxKUZbaDvPi89xZe9J7k.jpg 2260',
        'film-editing' => '/u6gtbe7xByGU2Du7z7TuTHf7avc.jpg 2260',
    ),
    'tt0432283' => array( // Fantastic Mr. Fox
        'animated-feature-film' => '/3DiMsjOhdybyStKcCyEnfeGTCwQ.jpg 1969',
        'music-original-score' => '/xIOIxViBdZHvcMUuIM1hjNsbyG.jpg 1900',
    ),
    'tt2015381' => array( // Guardians of the Galaxy
        'makeup-and-hairstyling' => '/y5lC8EQNfOaOmUSrHCPvzKuHD2J.jpg 1920',
        'visual-effects' => '/gkYu744gqKYvCVTm6B69eAHZJdS.jpg 1920',
    ),
    'tt0209144' => array( // Memento
        'film-editing' => '/sNTupCXE0KcDvzi60UeWwmVJsSH.jpg 1452',
        'writing-original-screenplay' => '/6AQpTGMk72HQTgayVUBihdKJrsF.jpg 1920',
    ),
    'tt6723592' => array( // Tenet
        'art-direction' => '/5pLwZqvdqUBaG5vaxcSZdoBGWoZ.jpg 1920',
        'visual-effects' => '/zvcUx1RtIZWDxB2xVWsoZUXPKsu.jpg 2293',
    ),
    'tt0482571' => array( // The Prestige
        'art-direction' => '/elUSy8lPCALHQTjUe4n4s9YBvAS.jpg 3840',
        'cinematography' => '/edkqHFSucjxSzA7nyJbGVPLLQns.jpg 1427',
    ),
    'tt10370710' => array( // The Worst Person in the World
        'international-feature-film' => '/zzTuJFKS5jSoZ2PvzVwFnR0yHsn.jpg 3840',
        'writing-original-screenplay' => '/NtjLatLpk5eerqWR3tfmxLKN5f.jpg 2688',
    ),
    'tt0268126' => array( // Adaptation
        'actor-in-a-leading-role nm0000115' => '/9fXhnr3gq8bRAa8Fo13uTzloTDK.jpg 1920',
        'actor-in-a-supporting-role nm0177933' => '/b9WHYDdNCaFyA49ufmNMKZBYeCT.jpg 1830',
        'actress-in-a-supporting-role nm0000658' => '/9Jl2auIgC0mqGr5ZvehCTaFriVe.jpg 1920',
        'writing-adapted-screenplay' => '/eU8ijxq1MCUfCsbxjUQuWuNcgtp.jpg 1920',
    ),
    'tt0181875' => array( // Almost Famous
        'actress-in-a-supporting-role nm0005028' => '/fkwsl0w6msyzb3rUl9qqWgrGMXb.jpg 1990',
        'film-editing' => '/155tZ8KLxyTd4MxhsAU7NKv8Lei.jpg 3840',
        'writing-original-screenplay' => '/75tVAPk4sIKjxmfYgVLnbAwIdDD.jpg 1920',
    ),
    'tt0050105' => array( // An Affair to Remember
        'cinematography' => '/xCqINU98GVxYBTsaHzglnCNbTmc.jpg 1405',
        'costume-design' => '/3AVKMgFR1akDOKstGlq0LlKO610.jpg 1410',
        'music-original-song-score-or-adaptation-score' => '/bkkUbl0vqtujpcLtN8qNosn5yuB.jpg 1393',
        'music-original-song' => '/emXQrUUD0dkyRDZBlsqKNN70GY3.jpg 1280',
    ),
    'tt0120591' => array( // Armageddon
        'music-original-song' => '/yP6ARTrg0Re4oIIMv71YnDqg3Ol.jpg 1422',
        'sound-mixing' => '/3ofYgNRGtElT8V6mQ2OkQSUfXDf.jpg 1423',
        'sound-editing' => '/rmjwSfKjEV0RNlPLEadzDWlj1Nr.jpg 1280',
        'visual-effects' => '/1mst2HCmop5CFoBbRA83WP16FEP.jpg 1920',
    ),
    'tt1630029' => array( // Avatar: The Way of Water
        'best-picture' => '/AlIFUGFzxzb7G5KJWxShv1034No.jpg 3840',
        'art-direction' => '/t6EN8SjaElEMGJjZzbekxqGsiXl.jpg 3840',
        'sound-mixing' => '/rZAUAePCueGzTdDzRQe9wD8x1Ov.jpg 3840',
        'visual-effects' => '/fkGR1ltNbvERk3topo4dP3gWsvR.jpg 1909',
    ),
    'tt5726616' => array( // Call Me by Your Name
        'actor-in-a-leading-role nm3154303' => '/1zkQKk6HOdlZmCHDxjuD6XqS9Fc.jpg 1922',
        'music-original-song' => '/CPGhKEf3jB1qFGOteAcePcM3wl.jpg 3840',
        'best-picture' => '/unQeUvA5iDNAC8vFzBLO2yLhPoS.jpg 1846',
        'writing-adapted-screenplay' => '/unQeUvA5iDNAC8vFzBLO2yLhPoS.jpg 1846',
    ),
    'tt0317248' => array( // City of God
        'cinematography' => '/8ghL3aAGLzcFitCXGornEcpn3K5.jpg 1920',
        'directing' => '/61ybf8KA2ZmH7wFvKtJtHGrjlWX.jpg 1920',
        'film-editing' => '/ddeRA3TxzW7bFiBwaJIy8Guji1e.jpg 1920',
        'writing-adapted-screenplay' => '/o2wNzGCLyLyj8Q7ohihqFzoxrCd.jpg 1824',
    ),
    'tt14039582' => array( // Drive My Car
        'directing' => '/zrhH5y9N0yniRdEXb4dQsPJGTA2.jpg 1600',
        'international-feature-film' => '/pDoaMbtcPjuTSghwtcwxONrtNIx.jpg 1849',
        'best-picture' => '/UBMZTQPINTOoeLZKtj0NM4i2VD.jpg 1600',
        'writing-adapted-screenplay' => '/nCSDATnksuWz4exNXGE11boV5wx.jpg 1849',
    ),
    'tt0297884' => array( // Far from Heaven
        'actress-in-a-leading-role nm0000194' => '/nzUf23MfKA8AcKc58UVcY4FPIsq.jpg 1838',
        'cinematography' => '/3Dr9GMXLTUn7AXqq3zYmNxAjybK.jpg 1838',
        'music-original-score' => '/h0irTWKNSNYhGS5AM0FUCsHC0Xt.jpg 1838',
        'writing-original-screenplay' => '/j51ehIUykpMLYFVaGyMUklTlRBg.jpg 1771',
    ),
    'tt0360717' => array( // King Kong
        'art-direction' => '/iia2l11OXzagpXcd89ZBHBX7tGX.jpg 1920',
        'sound-editing' => '/iia2l11OXzagpXcd89ZBHBX7tGX.jpg 1920',
        'sound-mixing' => '/ztf4lSoEbMQ2uinAwt8usCNpnCp.jpg 1920',
        'visual-effects' => '/h20NPpYTiherwRroQqRtquG4R3A.jpg 2500',
    ),
    'tt0113627' => array( // Leaving Las Vegas
        'actor-in-a-leading-role nm0000115' => '/jFb8mNbNTDXCW7vpfKkSIt8rlGC.jpg 2862',
        'actress-in-a-leading-role nm0000223' => '/9ZcAxDW4d2hx3k3ua2A2P5jcM20.jpg 1280',
        'directing' => '/dpoXRjziBlUJHfU07OHQc45my3u.jpg 2873',
        'writing-adapted-screenplay' => '/jFb8mNbNTDXCW7vpfKkSIt8rlGC.jpg 2862',
    ),
    'tt1605783' => array( // Midnight in Paris
        'directing' => '/gR1LRuvKTzh2AvxGvfoBNNJHPMq.jpg 1841',
        'writing-original-screenplay' => '/wjEb0O0jKE8iGWFgteMF1VoAOs.jpg 1846',
    ),
    'tt0110932' => array( // Quiz Show
        'directing' => '/gGkuHqGw1Rg0rvwgUw3A4gGezye.jpg 1836',
        'best-picture' => '/kbRAuv084OZ2OfmLQzXto7U6rDE.jpg 1280',
        'writing-adapted-screenplay' => '/c3QGVjihFYcgOcHcH5GWzJWfJ62.jpg 1956',
    ),
    'tt2527336' => array( // Star Wars: The Last Jedi
        'music-original-score' => '/tm2Pg8JPzvgpfeGANGih4aSMBBN.jpg 3840',
        'sound-editing' => '/dYDhc4bFN3y1l3djJJZ0m64PlF.jpg 1429',
        'sound-mixing' => '/uzwYFjilONVjHQAgtjB26A8N6v1.jpg 2859',
        'visual-effects' => '/epVMXf10WqFkONzKR8V76Ypj5Y3.jpg 2841',
    ),
    'tt0078346' => array( // Superman
        'film-editing' => '/hZznGY2Tn4DWKWdYHQezpHuFs5y.jpg 1422',
        'sound-mixing' => '/AbWJG7rtSr6XzFX5Ga1gskW4ZI0.jpg 1920',
        'special-achievement-award-visual-effects' => '/hZznGY2Tn4DWKWdYHQezpHuFs5y.jpg 1422',
    ),
    'tt0075314' => array( // Taxi Driver
        'actor-in-a-leading-role nm0000134' => '/8YXkEvSkVPInuTgQdmSOMsnZexW.jpg 1725',
        'music-original-score' => '/orjyEE9ZcMefTsN8zT5ryQTdkIz.jpg 1280',
        'best-picture' => '/6aoyUbvu0419XLKLIMoH0TkEicH.jpg 2000',
    ),
    'tt0096754' => array( // The Abyss
        'art-direction' => '/sGnaQed1A4FlwMtwfd476w9Jyfy.jpg 1920',
        'cinematography' => '/2opqafWMeWuQFU3IbAGbOipLeim.jpg 3840',
        'sound-mixing' => '/9e1HTRO4nSLlr03ihmk1JqlG3he.jpg 1280',
        'visual-effects' => '/d199ZHjYrPzfUOTVrrfOSMnXbFf.jpg 1920',
    ),
    'tt0810819' => array( // The Danish Girl
        'actor-in-a-leading-role nm1519666' => '/aBg9sidLw7sjVZHoPtWTGSuQ4xE.jpg 1280',
        'actress-in-a-supporting-role nm2539953' => '/mtheVqiJNYapwI1vnibhLVL5RX9.jpg 1806',
        'costume-design' => '/8Nlem4abdfqIYNTwAlXqLSWsCJ6.jpg 1804',
        'art-direction' => '/4R7Y87FhmIWFdnrAdWi23I8sPvh.jpg 1280',
    ),
    'tt0119164' => array( // The Full Monty
        'music-original-song-score-or-adaptation-score' => '/gy8DNSjBeKYneQ1RMGVNoAQRPlm.jpg 2773',
    ),
    'tt0133093' => array( // The Matrix
        'film-editing' => '/Avuo1MX1Rh1YLJNNuyMSXFoo36w.jpg 2844',
        'sound-mixing' => '/4qOXI73IeA227XS2blFNraLjVYf.jpg 1920',
        'sound-editing' => '/8oXrReDV3lGAXPf8VkJ5SBaf7Bw.jpg 1408',
        'visual-effects' => '/oCkOhekO65sH5o3UnnWPStYHEnv.jpg 2362',
    ),
    'tt0094226' => array( // The Untouchables
        'actor-in-a-supporting-role nm0000125' => '/qJbMgG2ZkWOk7zdMfC4JVfEk10N.jpg 1444',
        'art-direction' => '/A3kuUByQcSXYQNf6qoOo7V8dVZI.jpg 1932',
        'costume-design' => '/6GB7SGvLFNKJ85Vmf7ztKK2uCDX.jpg 2233',
        'music-original-score' => '/iYhBwtjJV1yMccN9v9WTFh8ty6M.jpg 1920',
    ),
    'tt0092099' => array( // Top Gun
        'film-editing' => '/6OcLFh2a9jajIlrTWdt9Y1tyuJz.jpg 1920',
        'music-original-song' => '/wOPVY9plwH50ptwpJeAWgYQ7Y95.jpg 2560',
        'sound-mixing' => '/kLiOpOUs3UfDP6pZ7zaQQZcYgfU.jpg 1920',
        'sound-editing' => '/3Qpj4yxkJmdk8gkngdKjC6Ar3dh.jpg 1920',
    ),
    'tt0114709' => array( // Toy Story
        'music-original-song-score-or-adaptation-score' => '/m7mkW45uxEuWTOljRCaXlwkkomA.jpg 3840',
        'music-original-song' => '/7TuPIo1mJFiVdYaZKy5cCFVOG00.jpg 3840',
        'writing-original-screenplay' => '/8AqWECiUHnz1Crj69uB9vhiK9Le.jpg 3840',
        'special-achievement-award' => '/3ICg1xxeTHXmutpfi06sSTmy2gY.jpg 1920',
    ),
    'tt0095159' => array( // A Fish Called Wanda
        'actor-in-a-supporting-role nm0000177' => '/IAC2JJMJtW5BJMh9aH7e5wYZBw.jpg 1920',
        'directing' => '/3B7PfdDU7pQP4AbuXwlYyDTQ5iv.jpg 1920',
        'writing-original-screenplay' => '/ezbNGXMsv25ah4TXMCFyP6ZBrXO.jpg 1835',
    ),
    'tt0105265' => array( // A River Runs through It
        'cinematography' => '/haTl6bnicCkkKQjBj18GDSwaDZr.jpg 1849',
        'music-original-score' => '/haTl6bnicCkkKQjBj18GDSwaDZr.jpg 1849',
        'writing-adapted-screenplay' => '/pVueT018cnc1dJkULTZIcq53M9U.jpg 2428',
    ),
    'tt0472043' => array( // Apocalypto
        'makeup-and-hairstyling' => '/tuP2FbKtB6wJ1qLPQq8njDMDoay.jpg 1920',
        'sound-editing' => '/eNb0zhVdxdo9U0950s0LnrjndWR.jpg 1920',
        'sound-mixing' => '/xUfpLpVu1pmNrhSlfOpYJagVTzJ.jpg 3840',
    ),
    'tt0071230' => array( // Blazing Saddles
        'actress-in-a-supporting-role nm0001404' => '/xeAVcOsjfpe6LK4MIbqEedK772l.jpg 3308',
        'film-editing' => '/2SVPqerdmdmZhCMeVUe2iLrKeaH.jpg 1920',
        'music-original-song' => '/4crzi4jkX5qWVcOd0U8mkFOWZCC.jpg 2048',
    ),
    'tt0118749' => array( // Boogie Nights
        'actor-in-a-supporting-role nm0000608' => '/jG6UgeJEPHRCc3lbamPIh6AN9BS.jpg 1600',
        'actress-in-a-supporting-role nm0000194' => '/vdUZvapmfrc0ZmqHw00xZSLqVUm.jpg 1280',
        'writing-original-screenplay' => '/3bHJ1Yn2m9rVQjPRJx6MheYUch4.jpg 1416',
    ),
    'tt2381111' => array( // Brooklyn
        'actress-in-a-leading-role nm1519680' => '/dckr7HpBrq43021JKvxE7c0FVDG.jpg 1600',
        'best-picture' => '/3lVnkRRO10r2oj9gp7rp4gIuT0P.jpg 1600',
    ),
    'tt0103939' => array( // Chaplin
        'actor-in-a-leading-role nm0000375' => '/t3juhhXzE1Xma34GU3yuMuYYcY6.jpg 1920',
        'art-direction' => '/f93LmRai5HYtplxWPax3LkoaM2f.jpg 3464',
        'music-original-score' => '/uvLN6XgNcjPXAaj2excHqYcqQGd.jpg 3464',
    ),
    'tt6543652' => array( // Cold War
        'cinematography' => '/ztn1jCArw3iGe8KYy10GWxPt3B.jpg 3840',
        'directing' => '/gy0n6bQ84hWLl64rE5BvNlW0Nm5.jpg 1440',
        'international-feature-film' => '/ztn1jCArw3iGe8KYy10GWxPt3B.jpg 3840',
    ),
    'tt2953050' => array( // Encanto
        'animated-feature-film' => '/x8fHOhyVY5XIk8vz7bhHH8q1E9T.jpg 2661',
        'music-original-score' => '/x8fHOhyVY5XIk8vz7bhHH8q1E9T.jpg 2661',
        'music-original-song' => '/1OTnFugt1UoezcqL3VwM606ETbL.jpg 1920',
    ),
    'tt14961016' => array( // I'm Still Here
        'actress-in-a-leading-role nm0868639' => '/3q91N3fFaEkFLhWyvcMBaF3wge0.jpg 1920',
        'international-feature-film' => '/3VVRMngKzUgw1PV4wRrgtkDAbjK.jpg 3840',
        'best-picture' => '/txuLigJucFLp5c7CTzO6KANCwSE.jpg 3840',
    ),
    'tt5580036' => array( // I, Tonya
        'actress-in-a-leading-role nm3053338' => '/bBISl1GiVdk8dWlCutICcq68Ux9.jpg 2855',
        'actress-in-a-supporting-role nm0005049' => '/bBISl1GiVdk8dWlCutICcq68Ux9.jpg 2855',
        'film-editing' => '/up2SNazuc6mR97YbU9UG8MZ2G7B.jpg 3072',
    ),
    'tt7125860' => array( // If Beale Street Could Talk
        'actress-in-a-supporting-role nm0005093' => '/fzlzKzxLEAkWoxfmN7qC2rjgMdz.jpg 1700',
        'music-original-score' => '/sVJ03heQg5skIxJ5Ju8uemMtNBd.jpg 1705',
        'writing-adapted-screenplay' => '/jXYvLEsGYHjhwJH95E75lW708uO.jpg 1920',
    ),
    'tt0059314' => array( // Inside Daisy Clover
        'costume-design-color' => '/8WNTsc7l8JctV6nTPvMfW0eoFEw.jpg 1454',
        'art-direction-color' => '/6ZKq5RZ4TAxjXq63ZAqwhpCOaSj.jpg 1454',
    ),
    'tt1619029' => array( // Jackie
        'actress-in-a-leading-role nm0000204' => '/y5zYUGEmGN1zV2h0CJYdbllb01H.jpg 3840',
        'costume-design' => '/f9LP2fv28JssSS7aUoIbitvZMHt.jpg 3000',
        'music-original-score' => '/c5LxKTZA2oXelgK2AmON76hXbua.jpg 1600',
    ),
    'tt11271038' => array( // Licorice Pizza
        'directing' => '/9tPV2VnrikL8LPcKnnGODU9P9Ma.jpg 1920',
        'best-picture' => '/83w77J8LZOvlOO96AJnRyuhprl7.jpg 1280',
        'writing-original-screenplay' => '/kxy0LPUAc4GRwym0dyjI5Hnpr8H.jpg 1280',
    ),
    'tt0175880' => array( // Magnolia
        'actor-in-a-supporting-role nm0000129' => '/rWeBrat49fdCdnQyB7DCwL4zV18.jpg 1920',
        'music-original-song' => '/lI0KpFMgDja00ErGyjWQZdEx2np.jpg 3840',
        'writing-original-screenplay' => '/ft1UtWDnyKPt2wDaSs9SXbXnVub.jpg 1280',
    ),
    'tt0119654' => array( // Men in Black
        'makeup-and-hairstyling' => '/icdvPHjvOdjn1Ev5K2wbXkSRk7z.jpg 1920',
    ),
    'tt2382320' => array( // No Time to Die
        'music-original-song' => '/cCYDII9uqLmIKszD9Sqbm7hxV7b.jpg 1280',
        'sound-mixing' => '/qEPp7Ap9Zh20tULlxRSblvqIRRP.jpg 1280',
        'visual-effects' => '/cCYDII9uqLmIKszD9Sqbm7hxV7b.jpg 1280',
    ),
    'tt0162661' => array( // Sleepy Hollow
        'art-direction' => '/hFNqpIikjzegZPWy3bvhFZIhVL9.jpg 1843',
        'cinematography' => '/oeyiYvEsxWiWV2NXlAM7dMjRbxw.jpg 1843',
        'costume-design' => '/foAjMQ0u9oTGXe1GQMaIlyD7LKm.jpg 1835',
    ),
    'tt2527338' => array( // Star Wars: The Rise of Skywalker
        'music-original-score' => '/6uPBchjgJsiy2nVVHP5udUroAgY.jpg 3051',
        'sound-editing' => '/jn52me8AagfNt7r84SgQbV0R9ZG.jpg 2848',
        'visual-effects' => '/l6LuD8hy1jMfuPhxalDkbv5XqPO.jpg 1421',
    ),
    'tt1877830' => array( // The Batman
        'makeup-and-hairstyling' => '/3yaplY3i6rwwUQquOFHvxCmkawk.jpg 3840',
        'sound-mixing' => '/nu1fARVd5xx8PKSdUeQTz0wtjyo.jpg 1920',
        'visual-effects' => '/9JVTQNCN4zUF0IfShUvsOFsmo1Q.jpg 2560',
    ),
    'tt0440963' => array( // The Bourne Ultimatum
        'film-editing' => '/vc5ZtGmVM1GwiNJQ610nlB8xMPE.jpg 1800',
        'sound-editing' => '/hcllfNvmvIdwbK52KDttzsfeT2A.jpg 1420',
        'sound-mixing' => '/oZxlmdn5Hc3DFlFseyZMlZaaoWs.jpg 1420',
    ),
    'tt0027438' => array( // The Charge of the Light Brigade
        'assistant-director' => '/4Tse4B4uTNslIQDe88llK1kF63I.jpg 1280',
    ),
    'tt0363771' => array( // The Chronicles of Narnia: The Lion, the Witch and the Wardrobe
        'makeup-and-hairstyling' => '/3Rvok1jV9YOmfxA8dkDhQn4xck9.jpg 1933',
    ),
    'tt0071360' => array( // The Conversation
        'best-picture' => '/a35QCr4ajEOjxd57KZybNzDP7L2.jpg 1920',
        'sound-mixing' => '/wJXrh5N0KNHSsukJXe0xxuUwy3z.jpg 1914',
        'writing-original-screenplay' => '/3cHaTNI5YJPfq8SdZtcoFxGFZBH.jpg 2856',
    ),
    'tt3460252' => array( // The Hateful Eight
        'music-original-score' => '/9ukck73m1lTlsCsc1GRvNcFlaNS.jpg 1920',
    ),
    'tt0099810' => array( // The Hunt for Red October
        'film-editing' => '/lgv7pWxPhVrapUURnnl8eXtBfLe.jpg 3840',
        'sound-mixing' => '/uCK6emBkFNNK1affZYh8XqP9q8h.jpg 1400',
        'sound-editing' => '/yrVU57uPDrVkeYVdNJjwIpREt6J.jpg 1920',
    ),
    'tt0335345' => array( // The Passion of the Christ
        'cinematography' => '/rplJDpuEI5Gr34LnKOl1XLg9zIT.jpg 1920',
        'music-original-score' => '/b5T5AfMyhG7kWNeqjnYBaMw9qT.jpg 1920',
    ),
    'tt0037988' => array( // The Picture of Dorian Gray
        'art-direction-black-and-white' => '/5QfiYvHKkE1CtBZOD2RFO2XXanl.jpg 1281',
        'cinematography-black-and-white' => '/d7o2DDRk5oNmz0KRHuqp97mVexv.jpg 1281',
    ),
    'tt0418279' => array( // Transformers
        'sound-editing' => '/3t2yVwrI0rAnTK21apqBi0cuCZN.jpg 1516',
        'sound-mixing' => '/hhqIGDY0zJ5BQkxLgXaiQ12ROjR.jpg 1433',
        'visual-effects' => '/p4keVXRxWiG3Nb2wJxIa66Oo0zZ.jpg 3040',
    ),
    'tt1399103' => array( // Transformers: Dark of the Moon
        'sound-editing' => '/yANt5hjYbpuGpNKlTvpnI6JuTg1.jpg 1920',
        'sound-mixing' => '/g2ZULo4E3LqWLgQAuUgqoS9flTz.jpg 1280',
        'visual-effects' => '/tlLNZfa12nbz3OHvt7aNUKyfvf.jpg 1920',
    ),
    'tt0049934' => array( // War and Peace
        'cinematography-color' => '/hagY43tb1BJVSjD02QGeJJU20vh.jpg 1280',
        'costume-design-color' => '/imEhOti3UwnOrGGe7V1UtVky1gY.jpg 3840',
        'directing' => '/jqk9SLpJfkX7cYC7FUsigSxo12h.jpg 1920',
    ),
    'tt0048563' => array( // The Rose Tattoo
        'actress-in-a-leading-role nm0536167' => '/xqxXtIngItVaXirc5Csp9Apk6ex.jpg 1920',
        'art-direction-black-and-white' => '/2iRJd1m7Fqb3XwP7Gh5GGF6ryzz.jpg 1920',
        'best-picture' => '/ArUM8VSk89fLSoF1akeR8Zqgqfs.jpg 1920',
        'music-original-score' => '/xqxXtIngItVaXirc5Csp9Apk6ex.jpg 1920',
    ),
    'tt0087921' => array( // Places in the Heart
        'actress-in-a-leading-role nm0000398' => '/4DdpIzlP9oBvCGe4q8eWnheqjhe.jpg 1920',
        'best-picture' => '/4DdpIzlP9oBvCGe4q8eWnheqjhe.jpg 1920',
        'writing-original-screenplay' => '/4DdpIzlP9oBvCGe4q8eWnheqjhe.jpg 1920',
    ),
    'tt0038104' => array( // A Song to Remember
        'cinematography-color' => '/eS2RhKtoML1CSyhy48MKDOWZpcn.jpg 1920',
    ),
    'tt0038661' => array( // The Jolson Story
        'actor-in-a-leading-role nm0662972' => '/bRn2ATb4gzCs5a4bLvLQhl0UUz6.jpg 2000',
    ),
    'tt0079638' => array( // Norma Rae
        'actress-in-a-leading-role nm0000398' => '/5l58tPlYA1JaacBvcojq3YMQyL5.jpg 1600',
        'music-original-song' => '/5l58tPlYA1JaacBvcojq3YMQyL5.jpg 1600',
        'best-picture' => '/5l58tPlYA1JaacBvcojq3YMQyL5.jpg 1600',
    ),
    'tt0114746' => array( // 12 Monkeys
        'actor-in-a-supporting-role nm0000093' => '/pQ2TOLxmHZeWfvfWiqC6KCvcnvT.jpg 2220',
    ),
    'tt21823606' => array( // A Real Pain
        'actor-in-a-supporting-role nm0001085' => '/tOCo06HZjtrTR1T6hPPOxCm0hrB.jpg 1829',
        'writing-original-screenplay' => '/utTDPjhXTT3gfVrKOhrFBVTqt4v.jpg 1829',
    ),
    'tt1832382' => array( // A Separation
        'international-feature-film' => '/2wW15ZefdMEt1xlyKS5n6hQNNh6.jpg 1920',
        'writing-original-screenplay' => '/2wW15ZefdMEt1xlyKS5n6hQNNh6.jpg 1920',
    ),
    'tt0248667' => array( // Ali
        'actor-in-a-leading-role nm0000226' => '/rfneXouvb8AJKtnDyt6SdMugpyQ.jpg 1920',
    ),
    'tt1757678' => array( // Avatar: Fire and Ash
        'costume-design' => '/pN3eaCl3sqwrerU8UNdp40F2mK0.jpg 3840',
        'visual-effects' => '/wvsZk5fFvjXKitaWQ2KlYeAq4N3.jpg 3840',
    ),
    'tt0103776' => array( // Batman Returns
        'makeup-and-hairstyling' => '/oDqL3CBSOs8A6h4SwaiHVe4PHPX.jpg 1797',
        'visual-effects' => '/sJBqHV1u9JVQd1BwTvL1xPoQC8q.jpg 1920',
    ),
    'tt0078841' => array( // Being There
        'actor-in-a-leading-role nm0000634' => '/tXhvGj9Xs2OaITAQUYCqC9DLN9Z.jpg 1906',
        'actor-in-a-supporting-role nm0002048' => '/xKPzUymvXWdJXupneAEk0f3NWRv.jpg 1920',
    ),
    'tt0094737' => array( // Big
        'actor-in-a-leading-role nm0000158' => '/cnjUTFtx0tCm9znBdPasrQuKN3Y.jpg 1842',
        'writing-original-screenplay' => '/zAbeHx0NAUOOBsdNJyMca046WNG.jpg 2900',
    ),
    'tt0060176' => array( // Blow-Up
        'directing' => '/99nYMPGr74TslH5ZSWXjNUM83ss.jpg 1815',
        'writing-original-screenplay' => '/x1pPGEFglx4EyZAzVrpdyu4WwYc.jpg 1848',
    ),
    'tt0062765' => array( // Bullitt
        'film-editing' => '/tx9ThzsTClHSj8e2kIcx5Deg1OV.jpg 3632',
        'sound-mixing' => '/nz47ERO3aGeQhznRZ3nAzB8eICU.jpg 2434',
    ),
    'tt0074285' => array( // Carrie
        'actress-in-a-leading-role nm0000651' => '/8IbsIBKYwvGf7IvpUXfHx2jCPip.jpg 1807',
        'actress-in-a-supporting-role nm0001453' => '/mK7tWrKuInesRJ3ZsNhIgZOwJRD.jpg 1280',
    ),
    'tt0162222' => array( // Cast Away
        'actor-in-a-leading-role nm0000158' => '/bdO24JwOiv1r0WV7VPyM1ZnI4Q.jpg 1920',
        'sound-mixing' => '/mqYP8KJ0lrLcSzghe3o27mbciaU.jpg 1920',
    ),
    'tt0140888' => array( // Central Station
        'actress-in-a-leading-role nm0005244' => '/1fqw5WdfTh5fuA6x7ju0nywmjkO.jpg 1920',
        'international-feature-film' => '/xxiuaCz6pyiySgwIWQIfOoUouUH.jpg 1920',
    ),
    'tt0376541' => array( // Closer
        'actress-in-a-supporting-role nm0000204' => '/1mrAJ2iP0CxGK7xGgSzW4Sl6mLq.jpg 1280',
    ),
    'tt0097216' => array( // Do the Right Thing
        'actor-in-a-supporting-role nm0000732' => '/3EfLtgHi1vxfL7d8u0U0Gyc1U9i.jpg 3840',
        'writing-original-screenplay' => '/8uQRpN3JkD24yL1NjUP2YdSsgNf.jpg 1845',
    ),
    'tt0109707' => array( // Ed Wood
        'actor-in-a-supporting-role nm0001445' => '/mmzcbm1Y9GhIvq5XoFuVrgYpyK2.jpg 1920',
        'makeup-and-hairstyling' => '/554Qx2wrgQ5Z1ITF8fl78cxZ2v6.jpg 1920',
    ),
    'tt0032455' => array( // Fantasia
        'special-award nm0831439' => '/3ME9eI5E3lBzheUHCj5qabWjzQT.jpg 1432',
        'special-award nm0000370' => '/vQASSoRc1j7uPmYPKGPEDuqO52d.jpg 1432',
    ),
    'tt1907668' => array( // Flight
        'actor-in-a-leading-role nm0000243' => '/mG8PDdaCANAVQMrjTKc69Z7NjF3.jpg 1920',
        'writing-original-screenplay' => '/ysfkgosAesgSbiJHdL3amyosTtA.jpg 1280',
    ),
    'tt0109831' => array( // Four Weddings and a Funeral
        'best-picture' => '/n1sCKxGsf4WMA3JvV55P7qDLRY5.jpg 1920',
        'writing-original-screenplay' => '/12j2zVqYnd1Lw08CGnMqexLZU0e.jpg 1920',
    ),
    'tt0087332' => array( // Ghostbusters
        'music-original-song' => '/5buV0DOvzGzc4WEC9k7BxLuiomH.jpg 1920',
        'visual-effects' => '/ad8C6DhTA8Z1vt3LCDOgkpeDURa.jpg 1920',
    ),
    'tt2718492' => array( // Ida
        'cinematography' => '/ugQadxTLOt1vekLpokwWgvzI0Pu.jpg 2400',
        'international-feature-film' => '/qioTlpjvJnfU0jQM7huo79qWFjj.jpg 2400',
    ),
    'tt1791528' => array( // Inherent Vice
        'costume-design' => '/dtfvubFcCdYTWBTgtkyyWQGs68w.jpg 1920',
        'writing-adapted-screenplay' => '/rquJdWFE1btwtLFqCChYAGCWiuE.jpg 1280',
    ),
    'tt2042568' => array( // Inside Llewyn Davis
        'cinematography' => '/rMblXIqLhiAIVvFcmdC0HxMkW0Y.jpg 3840',
        'sound-mixing' => '/nnaUAkXgMKmkMI4Go6q4Q5q4nKm.jpg 3840',
    ),
    'tt0049388' => array( // Julie
        'music-original-song' => '/4cEHUHsQPLZOcuFwCGjeKSHGq7r.jpg 1920',
        'writing-original-screenplay' => '/1kLqpwuCUmxLKGqimeGCYiini1e.jpg 1920',
    ),
    'tt4302938' => array( // Kubo and the Two Strings
        'animated-feature-film' => '/pobdGMjWomDnoWhCCRwWmG6NMVp.jpg 1920',
        'visual-effects' => '/x64TXbuGRIxAx6TQXPH8KtHNGlb.jpg 1280',
    ),
    'tt0047528' => array( // La Strada
        'international-feature-film' => '/dWZjM9PX1Z12A82DvofOIEwN0lL.jpg 1280',
        'writing-original-screenplay' => '/3ZVc4otYOcXCPHEZMQsthyATIVk.jpg 1280',
    ),
    'tt0091419' => array( // Little Shop of Horrors
        'music-original-song' => '/5HoEGhJsRgJoPWqCjLaQhhmFPyk.jpg 3840',
        'visual-effects' => '/sBP7O3Xj30UzRsfO97lPQtfdCo8.jpg 2900',
    ),
    'tt0104797' => array( // Malcolm X
        'actor-in-a-leading-role nm0000243' => '/2kcem95WK7vTuSbZOLsi67Js3Cz.jpg 3691',
        'costume-design' => '/4hNh9MMwKLX7vyDbze648ok1mAX.jpg 1600',
    ),
    'tt0079522' => array( // Manhattan
        'actress-in-a-supporting-role nm0000446' => '/gcDACpXi7gWrflVe4HlNiLsZOgC.jpg 1920',
        'writing-original-screenplay' => '/5D5iLolgDSN82eb5u8XYWlpxgGn.jpg 2080',
    ),
    'tt9603212' => array( // Mission: Impossible - Dead Reckoning Part One
        'sound-mixing' => '/31mEUgCt3mHjrc0PWTHiIdhLHPi.jpg 1429',
        'visual-effects' => '/dGu4WJDANvvI5XtZhcq7E5CPjwy.jpg 1848',
    ),
    'tt0120780' => array( // Out of Sight
        'writing-adapted-screenplay' => '/nUgKSOpK6xKwvqiOR9bp8NZzWc1.jpg 1849',
    ),
    'tt8291806' => array( // Pain and Glory
        'actor-in-a-leading-role nm0000104' => '/yKLY3QbiXPIridfxNDZDUkeezhs.jpg 1517',
        'international-feature-film' => '/7JfP5dRsVKRzmHGwuAF82WYN1Sx.jpg 1438',
    ),
    'tt12618926' => array( // Parallel Mothers
        'actress-in-a-leading-role nm0004851' => '/vfUv8tPgaWof2fFYuRfcONXftko.jpg 1849',
        'music-original-score' => '/1y4Yu6WKfyb58FSaSffe26UlMEV.jpg 1846',
    ),
    'tt0032910' => array( // Pinocchio
        'music-original-score' => '/pNkD8bvfadyqNG8rbxLq7idkDc7.jpg 1920',
        'music-original-song' => '/5tXfnez2sC0LbtrsRxemfL8JxEC.jpg 1280',
    ),
    'tt0119942' => array( // Primary Colors
        'actress-in-a-supporting-role nm0000870' => '/i6uS8xfcQOumlb2EmO2Mx20ruzh.jpg 2283',
        'writing-adapted-screenplay' => '/kmcseV6H0H2l4TaYK1n3VLJvWia.jpg 1920',
    ),
    'tt0093818' => array( // Radio Days
        'art-direction' => '/dw0WDCIemFPbgKSQD1vRfh4lTpb.jpg 1280',
        'writing-original-screenplay' => '/a5UmaYykHM1bA72rYAaWBUhzapK.jpg 3595',
    ),
    'tt3748528' => array( // Rogue One: A Star Wars Story
        'sound-mixing' => '/aswjvuvNVhezjjorJS9hgi7FqQk.jpg 1920',
        'visual-effects' => '/9vn6Od8ARqUvixKoN418pXppZug.jpg 1525',
    ),
    'tt0988045' => array( // Sherlock Holmes
        'art-direction' => '/vMeOS3LC2kRSbIY5EYa29AiVT6n.jpg 1280',
        'music-original-score' => '/tOvdg7ivJRKunspBzJ3hzd3251q.jpg 3840',
    ),
    'tt0029583' => array( // Snow White and the Seven Dwarfs
        'music-original-song-score-or-adaptation-score' => '/9efvnw29XKMiXIk06x5ZBVS43aF.jpg 3840',
        'special-award' => '/iIWU6FYUfw34HRkfubWwZH7qhRb.jpg 3840',
    ),
    'tt0287467' => array( // Talk to Her
        'directing' => '/5BIMg7gpyLi4z3OjzzczzJYzT47.jpg 1623',
        'writing-original-screenplay' => '/5BIMg7gpyLi4z3OjzzczzJYzT47.jpg 1623',
    ),
    'tt0066769' => array( // The Andromeda Strain
        'film-editing' => '/cHpZMNqQ8POOfZT0KEhaWN4xNhT.jpg 1365',
    ),
    'tt8368368' => array( // The Apprentice
        'actor-in-a-leading-role nm1659221' => '/50ZvtHuBSVJtLl2HE2dxCMiw50j.jpg 3200',
        'actor-in-a-supporting-role nm0834989' => '/dTdUBmyKwjgsPOwmVCSUIL6YYpD.jpg 3200',
    ),
    'tt0115988' => array( // The Crucible
        'writing-adapted-screenplay' => '/nNfDXCpOrzrlVU0XLSBp4yIMc66.jpg 1849',
    ),
    'tt0106918' => array( // The Firm
        'music-original-score' => '/yIBwAeAK2XTXPF8kWsR1EfMRIs0.jpg 1280',
    ),
    'tt0063374' => array( // The Odd Couple
        'film-editing' => '/kWlhhdHhWLqMqpp4Ngf6cO5jOXF.jpg 1440',
        'writing-adapted-screenplay' => '/lnwhVAC3wIJgvAfE7xMCwpP2leq.jpg 1548',
    ),
    'tt0075005' => array( // The Omen
        'music-original-score' => '/9G6ZFNsoxnXcbweZk8MlFRIlO1k.jpg 1435',
        'music-original-song' => '/xzs25IwyrqYqA8Wku5NjymMxWPN.jpg 1600',
    ),
    'tt0063462' => array( // The Producers
        'actor-in-a-supporting-role nm0000698' => '/h0BjSgF0NG2Xf4RgukdPvtRW9eo.jpg 1479',
        'writing-original-screenplay' => '/wlTx030Hhgp8KVZSxXR1jI9AMmS.jpg 1479',
    ),
    'tt0094332' => array( // The Witches of Eastwick
        'music-original-score' => '/8DacRWlyDTfDxqMjq3zpV8VptXy.jpg 1600',
        'sound-mixing' => '/qMejGhTy1B4ne86lrUrsypIyof.jpg 1415',
    ),
    'tt1979376' => array( // Toy Story 4
        'animated-feature-film' => '/3FXLxOnd5LnvK8F5jUbIXOF9p9Y.jpg 2048',
        'music-original-song' => '/n4mPVvMWbMMp6LSkPNG1fCYfW0S.jpg 3835',
    ),
    'tt0084827' => array( // Tron
        'costume-design' => '/tpWMNchR0FK2eMA9AHDDIDexUN3.jpg 1920',
        'sound-mixing' => '/lStAIKfnCulF5n1zmYE35OpBiJ6.jpg 1920',
    ),
    'tt0493464' => array( // Wanted
        'sound-editing' => '/yDYD0lccRQyykSqXMVSgPIjiEye.jpg 3840',
        'sound-mixing' => '/qSeZH3JynVxCKNtR9waJZkJKcoG.jpg 1450',
    ),
    'tt0108551' => array( // What's Love Got to Do with It
        'actress-in-a-leading-role nm0000291' => '/ow5u27LapD6xMe24o2ITnZDoz7z.jpg 1280',
    ),
    'tt0072431' => array( // Young Frankenstein
        'sound-mixing' => '/v7ZUIfMPbWL8SrgEHE9SlSMk8SV.jpg 3691',
        'writing-adapted-screenplay' => '/9waotgF1LZMzzwhmIsMIcxyhwv6.jpg 1920',
    ),
    'tt0032551' => array( // The Grapes of Wrath
        'actress-in-a-supporting-role' => '/clLuOHXSQOgxDwkI3ZjpQFV9QXT.jpg 1280',
        'directing' => '/gTdfE8Kh5HnTFjIVReH5jd6kFKU.jpg 1429',
    ),
    'tt0033563' => array( // Dumbo
        'music-original-song-score-or-adaptation-score' => '/r1eYmAL3RcHCnYh1LyvhA1gcpj1.jpg 1440',
    ),
    'tt0038969' => array( // Song of the South
        'music-original-song' => '/fBXPz5REd9Oifnb8eqlHXERln3f.jpg 1280',
        'music-original-song-score-or-adaptation-score' => '/wz74X3kGkLg6PXFh8FzKn1vRvB0.jpg 3289',
        'special-award' => '/fBXPz5REd9Oifnb8eqlHXERln3f.jpg 1280',
    ),
    'tt0040725' => array( // The Red Shoes
        'art-direction-color' => '/y9YMcGeL8ImdcAGCFZ0I8nLwseB.jpg 1469',
        'music-original-score' => '/oQMoXlJetO87u1Nrd3hUZv2jvrH.jpg 1471',
    ),
    'tt0040897' => array( // The Treasure of the Sierra Madre
        'actor-in-a-supporting-role' => '/6gSYFE2wp3wQjcIs3aS0caWnHGo.jpg 1482',
        'directing' => '/c6HsdbgYM0eeuuIeeAulOIgyBHv.jpg 1457',
        'writing-adapted-screenplay' => '/ywgUXqFng2z3kWXZMOjGUGaGTd2.jpg 1457',
    ),
    'tt0041163' => array( // Battleground
        'cinematography-black-and-white' => '/6MvwcILtzRfaRo39vPvAFiKstPk.jpg 1920',
        'writing-original-screenplay' => '/6MvwcILtzRfaRo39vPvAFiKstPk.jpg 1920',
    ),
    'tt0041687' => array( // Neptune's Daughter
        'music-original-song' => '/AiJoBBuwNNYoHY25AWLf17DUKlK.jpg 2766',
    ),
    'tt0041996' => array( // Twelve O'Clock High
        'actor-in-a-supporting-role' => '/rAVwOGy3DXUW94N9OO2vRBnsMPh.jpg 1433',
        'sound-recording' => '/rAVwOGy3DXUW94N9OO2vRBnsMPh.jpg 1433',
    ),
    'tt0041959' => array( // The Third Man
        'cinematography-black-and-white' => '/345cas6ZLQE5I7ZdRmYjGIqzB0M.jpg 1436',
    ),
    'tt0045296' => array( // Viva Zapata!
        'actor-in-a-supporting-role' => '/f0YbVttBySZdDigrKdZ3Q1I7uPQ.jpg 1478',
        'art-direction-black-and-white' => '/dWR0Co5MsbfFzP4Bu4qigIQnc3v.jpg 1478',
        'music-original-score' => '/biL8EOKkCoisEAGXTsoFZ9gaSu.jpg 1478',
    ),
    'tt0045943' => array( // Julius Caesar
        'art-direction-black-and-white' => '/s1jPdi1ckLV3HwOz7SYGo8BqEan.jpg 2543',
    ),
    'tt0046672' => array( // 20,000 Leagues under the Sea
        'art-direction-color' => '/mLi9aXTBFjQoZO773BJxZth1nnw.jpg 2052',
        'visual-effects' => '/mLi9aXTBFjQoZO773BJxZth1nnw.jpg 2052',
    ),
    'tt0048445' => array( // Oklahoma!
        'sound-recording' => '/rFHNlniB4qY7Sgrzz4FVM2kvW2O.jpg 1536',
        'music-original-song-score-or-adaptation-score' => '/navdq9c60flQoe11ShAe7LoSrEg.jpg 1280',
    ),
    'tt0051411' => array( // The Big Country
        'actor-in-a-supporting-role' => '/A2lwI2VjmOisz2LsXCTpvMlFhPT.jpg 1424',
    ),
    'tt0057831' => array( // Zorba the Greek
        'art-direction-black-and-white' => '/rK22M6yVJgVTQSj91a8ILDJvwhM.jpg 1920',
        'cinematography-black-and-white' => '/rK22M6yVJgVTQSj91a8ILDJvwhM.jpg 1920',
        'actress-in-a-supporting-role' => '/rK22M6yVJgVTQSj91a8ILDJvwhM.jpg 1920',
    ),
    'tt0063518' => array( // Romeo and Juliet
        'cinematography' => '/1UZtXhNRuixlngnw2GAOV2xWmAn.jpg 2360',
        'costume-design' => '/bPCqIPsaHH4g8q6XSLi8O1MQvzx.jpg 1600',
    ),
    'tt0063522' => array( // Rosemary's Baby
        'actress-in-a-supporting-role' => '/zbAhzPz6C9vIYLBPuPHCUiWl7Ht.jpg 1920',
    ),
    'tt0064665' => array( // Midnight Cowboy
        'directing' => '/2nZyuvLeJSoqV16Yb0tGdb1BHUD.jpg 2859',
        'writing-adapted-screenplay' => '/ihWlJJlhDI56esQaRYUd45YZYJq.jpg 2852',
        'best-picture' => '/5fS8LIeourLL2h48yIJ6Ayitgox.jpg 3840',
    ),
    'tt0066817' => array( // Bedknobs and Broomsticks
        'visual-effects' => '/jEOYq2QUmwQk8DeXFqVgQzbs0Nn.jpg 1920',
    ),
    'tt0071455' => array( // Earthquake
        'sound-mixing' => '/tlyxIqohDhvcPBGvcepRSA3fzmZ.jpg 1452',
        'film-editing' => '/y2c6ytCtWS7yQL1MLtChbALmfhd.jpg 1280',
    ),
    'tt0073195' => array( // Jaws
        'music-original-score' => '/dPsHJCjBwdUbj1f0Y08pFo5BSmz.jpg 3840',
        'sound-mixing' => '/kJMLPj5enrZti8udTVeULlM70mz.jpg 3840',
        'film-editing' => '/rgBK6kt2dgQTqxurJF3moVLJI7r.jpg 1424',
    ),
    'tt0073440' => array( // Nashville
        'music-original-song' => '/2pidg6LjoSKMXDwJY8RJNWr4Bof.jpg 2048',
        'directing' => '/5hdr0b9asaqkSiVtnzxj1AopakT.jpg 2286',
    ),
    'tt0078748' => array( // Alien
        'visual-effects' => '/zUYFrUA9s9kmE8ngDm3NsVRXtn7.jpg 2839',
    ),
    'tt0087553' => array( // The Killing Fields
        'cinematography' => '/aM5lmF12EQJZerqmVxUdeZETgnP.jpg 1541',
        'film-editing' => '/zKRvhyr7gJbxesEay1SAnUgvIWW.jpg 1541',
        'actor-in-a-supporting-role' => '/2NUD0qmgrTJFQMaaVu2qlFAFF2f.jpg 1541',
    ),
    'tt0088933' => array( // Cocoon
        'visual-effects' => '/ekEK9tRvpZVYPl5rjUA5cSWKsER.jpg 1920',
        'actor-in-a-supporting-role' => '/takaDNBlF8kaBge7Dqg8bSktfzb.jpg 1920',
    ),
    'tt0097441' => array( // Glory
        'actor-in-a-supporting-role' => '/plEHHKDM017emB2dEozz8Z5Fvny.jpg 2919',
        'cinematography' => '/akAQQwLNG95djCwQn7mmeej4C0z.jpg 2894',
        'sound-mixing' => '/eW8c4u3WhOVkPMnfe294lXggO3i.jpg 1280',
    ),
    'tt0097499' => array( // Henry V
        'costume-design' => '/1qUPGGPVdM0AypGtHYnbRqvAlau.jpg 1809',
    ),
    'tt0097757' => array( // The Little Mermaid
        'music-original-song' => '/bgoth6PHg8rdEvxlzBJ94AzOawk.jpg 3840',
        'music-original-score' => '/yaLBXDPiedx59wrAfYGLZOIPJ12.jpg 3840',
    ),
    'tt0099653' => array( // Ghost
        'actress-in-a-supporting-role' => '/shOMISBtaEKukZTfUVTCFOL8085.jpg 3015',
        'writing-original-screenplay' => '/sOcQ0kInrdwmqmWkVoVyWf6rcYk.jpg 1920',
    ),
    'tt0101414' => array( // Beauty and the Beast
        'music-original-score' => '/wwuOOyGdeQzgmW7N2H8XIbkomd8.jpg 3840',
    ),
    'tt0103639' => array( // Aladdin
        'music-original-score' => '/ZGe9cQ8gsHt5hSY8wTRoHkt3hm.jpg 1846',
        'music-original-song' => '/mDJoQfq3Yu3g8VYYgb3jLDA8uTM.jpg 1920',
    ),
    'tt0103874' => array( // Bram Stoker's Dracula
        'costume-design' => '/uvQHQZqJmkbuBEgrM2wiDKfHwl8.jpg 1842',
        'makeup-and-hairstyling' => '/aLPoFIvBBn66KDvs8cXL2Orcv5r.jpg 1920',
        'sound-editing' => '/eCbXpP4oloB05yR3UuXgWcosmZS.jpg 1920',
    ),
    'tt0107290' => array( // Jurassic Park
        'visual-effects' => '/euKAjE14obmBV38Znize5v8zppI.jpg 1842',
        'sound-editing' => '/ouU0mykC43EUdTSy5pUoe3KIIz9.jpg 1845',
        'sound-mixing' => '/x1tVfYIm0GBrrVKenOIl2h93w2r.jpg 2466',
    ),
    'tt0107818' => array( // Philadelphia
        'actor-in-a-leading-role' => '/hb4x4BSdmfoGZlApVs1bIKXYT1D.jpg 2753',
        'music-original-song' => '/eNAjkNVZCLRx2V1pK0HXQfxfoNt.jpg 2770',
    ),
    'tt0106226' => array( // The Age of Innocence
        'costume-design' => '/bPBbGJqqIQV69FcWrre1bTDf2jE.jpg 3000',
    ),
    'tt0114148' => array( // Pocahontas
        'music-original-song-score-or-adaptation-score' => '/4Uom7UwnTf3YoL7aHaPwSsisUC0.jpg 2048',
    ),
    'tt0114814' => array( // The Usual Suspects
        'actor-in-a-supporting-role' => '/eNKLwN810eJVM8gwBhTpEZqCVVQ.jpg 1280',
        'writing-original-screenplay' => '/eXbqFwNLeFvJ0P6ydcCurc3hGxc.jpg 2248',
    ),
    'tt0181865' => array( // Traffic
        'actor-in-a-supporting-role' => '/7qIuxTSpDv5upnE9ofUhaWD91Jl.jpg 1920',
        'directing' => '/t9vgxUaWOZSnXs0wEjipckB7XPs.jpg 3700',
        'film-editing' => '/5f9Hw6vQBp2WRleWdasleI6MKRa.jpg 1920',
        'writing-adapted-screenplay' => '/dOy81jYXEbXIOeQYGUrPSh4UHJv.jpg 3840',
    ),
    'tt0397535' => array( // Memoirs of a Geisha
        'art-direction' => '/21VX8RntRC8L17celVoHMvlhUy5.jpg 1920',
        'cinematography' => '/21VX8RntRC8L17celVoHMvlhUy5.jpg 1920',
        'costume-design' => '/21VX8RntRC8L17celVoHMvlhUy5.jpg 1920',
        'sound-editing' => '/21VX8RntRC8L17celVoHMvlhUy5.jpg 1920',
        'sound-mixing' => '/21VX8RntRC8L17celVoHMvlhUy5.jpg 1920',
    ),
    'tt1014759' => array( // Alice in Wonderland
        'art-direction' => '/hJmP4kUiNxtbY0KU0xl2kuCwpdV.jpg 2126',
        'costume-design' => '/wc2V0LLI616rLzA3wJtJuhhlmEQ.jpg 1280',
    ),
    'tt2294629' => array( // Frozen
        'animated-feature-film' => '/6DtJ8BMwre9c4s1G2DjE1UfFMf1.jpg 1920',
        'music-original-song' => '/tCUXIfiWbhzjw0EdGlljssYLsQI.jpg 1920',
    ),
    'tt1343092' => array( // The Great Gatsby
        'costume-design' => '/4HNOlmg1Xm2N5tHEJ2WAGx4suIW.jpg 1422',
        'art-direction' => '/NU5hOt5IMECItVfVGvExUaB1G6.jpg 1422',
    ),
    'tt2380307' => array( // Coco
        'animated-feature-film' => '/lxfCCC41yC4KEHBYtB7E0YsWA9c.jpg 3840',
        'music-original-song' => '/9Fs9oONsUDi5Lr7sl8UgrzneLX4.jpg 3038',
    ),
    'tt1213641' => array( // First Man
        'visual-effects' => '/lVRGjzYMVj95uANa23f82p9f9HK.jpg 1439',
        'sound-mixing' => '/7Z7I9ZNRQ126fbwrjTFoiOmlva6.jpg 2834',
    ),
    'tt1950186' => array( // Ford v Ferrari
        'film-editing' => '/31wfKtLNgtspJr9zoTkNniZCFeF.jpg 2251',
        'sound-editing' => '/3yuB9xcQvGb7qGe2avas4Y8foBV.jpg 1920',
    ),
    'tt2948372' => array( // Soul
        'animated-feature-film' => '/3hrNYIWcQgPmujqJd6h8pcb6mEm.jpg 3840',
        'music-original-score' => '/ykuWe4OiiuBUWlaWTzfp8Iu4DgE.jpg 3840',
    ),
    'tt9115530' => array( // The Eyes of Tammy Faye
        'makeup-and-hairstyling' => '/9xA0LhbkvwOmai1qmSdC66PO3sv.jpg 3840',
        'actress-in-a-leading-role' => '/umOCYmnpLndweQ0qd8tLRmZyj4N.jpg 2114',
    ),
    'tt16311594' => array( // F1
        'sound-mixing' => '/nlgP4HvNJE24DOxPu2vEy3XLDpo.jpg 2840',
    ),
    'tt14905854' => array( // Hamnet
        'actress-in-a-leading-role' => '/a2env1cTNfZxsoWqBuHvi0FLmSv.jpg 1678',
    ),
    'tt31193180' => array( // Sinners
        'actor-in-a-leading-role' => '/jONSbZ92K3tvDEsYrBuog5DW1KL.jpg 1920',
        'writing-original-screenplay' => '/gr0UzcH4uSf8TirGCf8nhPOLY63.jpg 1920',
        'cinematography' => '/jMwzQarkP6p9R8HgepJCRLhZZBr.jpg 3840',
        'music-original-score' => '/oN5noU4ThF4pRhJVkATcG7kSV9E.jpg 3840',
        'makeup-and-hairstyling' => '/9fyLuoOQQ1jLcAOofggzMbQ5045.jpg 2506',
    ),
    'tt30953759' => array( // No Other Land
        'documentary-feature' => '/eeFJGv9NAsMQYJ8oa1qIiYobeNA.jpg 1923',
    ),
    'tt17526714' => array( // The Substance
        'makeup-and-hairstyling' => '/6Hh60razFAu1lmSm72B9cdDvEMC.jpg 1423',
        'best-picture' => '/dv8arG1OenuTsxcNllzbmyW5twE.jpg 1920',
    ),
    'tt23561236' => array( // American Fiction
        'writing-adapted-screenplay' => '/uJSIDJy92oDDqZJftrGRhWXHoow.jpg 1451',
    ),
    'tt23289160' => array( // Godzilla Minus One
        'visual-effects' => '/g9YlEHnShgNAnvN0jOoYn6U87rV.jpg 1287',
    ),
    'tt14849194' => array( // The Holdovers
        'actress-in-a-supporting-role' => '/7Xdt7EMTKLfrx9WOFovkc9CEPwu.jpg 1798',
    ),
    'tt1016150' => array( // All Quiet on the Western Front
        'cinematography' => '/mI3OtZVO132pYSe7Bvli98pJ6cc.jpg 1920',
        'art-direction' => '/iF9t7ErELtCZ3VFQKSq2Drqd4DX.jpg 3000',
        'music-original-score' => '/m9qBX1fxuoXlhkd48fHk8YPJkF2.jpg 1920',
        'international-feature-film' => '/g0xaEzy1UZTq4YJHP5QpTW3l3Sq.jpg 1920',
    ),
    'tt14625872' => array( // An Irish Goodbye
        'short-film-live-action' => '/5eI5gZwua6YrBI0736E6rNH6KJf.jpg 1920',
    ),
    'tt9114286' => array( // Black Panther: Wakanda Forever
        'costume-design' => '/mC15UQwMjA9TrUd5a7AoiimxD2c.jpg 2844',
        'visual-effects' => '/jvwSZfesS63ErgLnvWTOmjElpUz.jpg 3840',
    ),
    'tt8178634' => array( // RRR
        'music-original-song' => '/43mZ64OmNVWiWQg5RryxnnaYovY.jpg 3562',
    ),
    'tt13833688' => array( // The Whale
        'actor-in-a-leading-role' => '/gSkO9BqdiDR2ltRrsub7AVL75Tq.jpg 2400',
        'makeup-and-hairstyling' => '/o8yy394kS21ByYS5YRjaL8hx4Da.jpg 1920',
    ),
    'tt13669038' => array( // Women Talking
        'writing-adapted-screenplay' => '/4kYrxycoNT2VFLYXb7B9ulnJYON.jpg 3840',
    ),
    'tt12789558' => array( // Belfast
        'writing-original-screenplay' => '/1RTn8Ln7noDqB7UuNIjo5b5HCXT.jpg 3840',
    ),
    'tt10366460' => array( // CODA
        'best-picture' => '/z5DE27UJpVQgZanEkJV9e0iFGrF.jpg 3680',
        'actor-in-a-supporting-role' => '/eC6kZL98zhikSuobbqNj83FtCgJ.jpg 3664',
        'writing-adapted-screenplay' => '/z5DE27UJpVQgZanEkJV9e0iFGrF.jpg 3680',
    ),
    'tt3228774' => array( // Cruella
        'costume-design' => '/dXxeh0v8M7oYhusWbQz2Sgq6WQ1.jpg 1280',
    ),
    'tt10293406' => array( // The Power of the Dog
        'directing' => '/IL2Ps9DEZ0poJIEjhs7mc5rQ40.jpg 1525',
    ),
    'tt3581652' => array( // West Side Story
        'actress-in-a-supporting-role' => '/qYLoVe0UKahrFdFlLQaO7Ql2Mmr.jpg 3050',
    ),
    'tt10288566' => array( // Another Round
        'international-feature-film' => '/awhiw3ptz1W4wfthhRTzwjYPjkI.jpg 1600',
    ),
    'tt9784798' => array( // Judas and the Black Messiah
        'actor-in-a-supporting-role nm2257207' => '/sndCnDTB2LsjoWVp3Ig1syA8Wxj.jpg 1920',
        'music-original-song' => '/F5QEp1Y66nhVcd4608zYUBHHLP.jpg 1920',
    ),
    'tt10633456' => array( // Minari
        'actress-in-a-supporting-role' => '/9DE4q0mqcs9cRGoCeaHqkNtFQvU.jpg 1423',
    ),
    'tt9770150' => array( // Nomadland
        'best-picture' => '/lpeODnL4SKcqq6mYt2eINZVw6Ql.jpg 3600',
        'directing' => '/kMc3SfSQCy2HhgxmX9SMzzJWu51.jpg 3600',
        'actress-in-a-leading-role' => '/ehpMUwekFSSlO7wtK2wdODbi7Hu.jpg 3840',
    ),
    'tt9620292' => array( // Promising Young Woman
        'writing-original-screenplay' => '/yZeCvNLxfQlZ5ZRZFsP5tuInUiM.jpg 2859',
    ),
    'tt5363618' => array( // Sound of Metal
        'film-editing' => '/zLlLaLmcgMbvoG2RewpMsi77Xbw.jpg 1920',
        'sound-mixing' => '/fpjqFy5xfYyCitDnpsI47KJNW9G.jpg 1920',
    ),
    'tt10272386' => array( // The Father
        'actor-in-a-leading-role' => '/1Rzmn8pd1hQcTB1WTjTtvlCc5tU.jpg 1430',
        'writing-adapted-screenplay' => '/1Rzmn8pd1hQcTB1WTjTtvlCc5tU.jpg 1430',
    ),
    'tt8579674' => array( // 1917
        'cinematography' => '/cqa3sa4c4jevgnEJwq3CMF8UfTG.jpg 3840',
        'sound-mixing' => '/oLnrv52O6UdTGHSCysrnFsH2rPt.jpg 1452',
        'visual-effects' => '/6Pf5PnPQ8U3rr2IsQP6eF1406Vk.jpg 1452',
        'music-original-score' => '/t3VZPH4VS0LkpJjMR6T0ppsdavA.jpg 3840',
    ),
    'tt7653254' => array( // Marriage Story
        'actress-in-a-supporting-role' => '/ngBy7pQMgCb026Ldcd5mDxCUdpQ.jpg 1600',
        'music-original-score' => '/uWcBZUBsijWuaIilC6u0qZf0VwP.jpg 3591',
    ),
    'tt2066051' => array( // Rocketman
        'music-original-song' => '/kyghBJpRFgLMfXoU6w8G5ku9PqC.jpg 1426',
    ),
    'tt1517451' => array( // A Star Is Born
        'music-original-song' => '/vg9gphmvaLmJlHdDQTh2UI6Pr4i.jpg 1422',
        'actor-in-a-leading-role' => '/dzrP59393yCBhf5YqVzLhVUCCHU.jpg 1280',
        'best-picture' => '/vg9gphmvaLmJlHdDQTh2UI6Pr4i.jpg 1422',
    ),
    'tt7775622' => array( // Free Solo
        'documentary-feature' => '/l696353MjpCJQazckBxHpqYzFzQ.jpg 1920',
    ),
    'tt6966692' => array( // Green Book
        'best-picture' => '/yJCOTcyVyO6J5OJhaSH9gmUqVlh.jpg 3840',
        'actor-in-a-supporting-role' => '/yJCOTcyVyO6J5OJhaSH9gmUqVlh.jpg 3840',
        'writing-original-screenplay' => '/zCnhh3ZnbmRQ1BGeeRWXvY8LLF.jpg 3840',
    ),
    'tt6155172' => array( // Roma
        'directing' => '/2uIRo5FKVYWEQ5XRi4R9HGgcMdL.jpg 2048',
        'cinematography' => '/41c5dNV7cI4G2tFiacKuaLh5zMM.jpg 2048',
        'international-feature-film' => '/psNU7fYAqsvjgc9o8oy0nA5DzG8.jpg 2048',
    ),
    'tt5083738' => array( // The Favourite
        'actress-in-a-leading-role' => '/vUSXDU3geNt6Qk6nXxAUm43v4TZ.jpg 2239',
    ),
    'tt5639354' => array( // A Fantastic Woman
        'international-feature-film' => '/A3RYhmb5TUlZlaIOzpkcP1VwRGl.jpg 1892',
    ),
    'tt4555426' => array( // Darkest Hour
        'actor-in-a-leading-role' => '/eh47o0w2w6R8XDIsVQJu88wcNc.jpg 1920',
        'makeup-and-hairstyling' => '/4iXTz1x5lHKR4DEs9gi2zVrEZJR.jpg 1920',
        'art-direction' => '/eh47o0w2w6R8XDIsVQJu88wcNc.jpg 1920',
        'best-picture' => '/eh47o0w2w6R8XDIsVQJu88wcNc.jpg 1920',
        'cinematography' => '/4iXTz1x5lHKR4DEs9gi2zVrEZJR.jpg 1920',
    ),
    'tt6186970' => array( // The Silent Child
        'short-film-live-action' => '/dTSJbbJX4qsITXsw7nilyxwKyVJ.jpg 3840',
    ),
    'tt5027774' => array( // Three Billboards outside Ebbing, Missouri
        'actress-in-a-leading-role' => '/gQUD25IN4rmOieQRGDXWjuJneX6.jpg 1280',
        'actor-in-a-supporting-role nm0005377' => '/uTe4qRb58dDpNsmwTQ7FPnRWAz4.jpg 3840',
    ),
    'tt3183660' => array( // Fantastic Beasts and Where to Find Them
        'costume-design' => '/oKniu8RDSb5e2sZBCcxtdEbcaTu.jpg 1531',
    ),
    'tt3783958' => array( // La La Land
        'directing' => '/tkBx8aYZ0DVRWSXeEzyVDP6oUBA.jpg 1328',
        'actress-in-a-leading-role' => '/frM7tvt49DjYJx5TW7GSDyRogEw.jpg 1600',
        'cinematography' => '/tiOy4tAl9DEXqkPesnfUUBRYRO9.jpg 2046',
        'art-direction' => '/5j5heSSR8iGN36Pk1iAtrOVLpHh.jpg 1280',
        'music-original-score' => '/mZ45KlbRME9Vmav3P6ZjQWHBEpG.jpg 1403',
        'music-original-song' => '/yNkvZD7aMz8xaPvvNRJ2bX8DQsK.jpg 1337',
        'costume-design' => '/yNkvZD7aMz8xaPvvNRJ2bX8DQsK.jpg 1337',
    ),
    'tt1386697' => array( // Suicide Squad
        'makeup-and-hairstyling' => '/9aoVh5nkQ93TSU3kF02rI4zm0J1.jpg 1838',
    ),
    'tt3040964' => array( // The Jungle Book
        'visual-effects' => '/iRcB6nZY6vVTtKrYwWlpTLMUSVI.jpg 1848',
    ),
    'tt5186714' => array( // The Salesman
        'international-feature-film' => '/1LyyJtquHYb2hAD7bpmLxAty1Xu.jpg 3840',
    ),
    'tt3682448' => array( // Bridge of Spies
        'actor-in-a-supporting-role' => '/gzSAERp8pfV4Z8krY3NDsHgpFxt.jpg 2250',
        'music-original-score' => '/771YDBAL9dGl9uuPvgYaOLq7aeN.jpg 3840',
    ),
    'tt0470752' => array( // Ex Machina
        'visual-effects' => '/kGO3prcZ5Vso8df1YAOt1ZiYrJw.jpg 1429',
    ),
    'tt3170832' => array( // Room
        'actress-in-a-leading-role' => '/rd6PPMWzmO9oKzI8ofK6p7BqmC4.jpg 3840',
    ),
    'tt2379713' => array( // Spectre
        'music-original-song' => '/8YcKe9Zx0aDDLFzSNu7VspE5eFw.jpg 3840',
    ),
    'tt1895587' => array( // Spotlight
        'best-picture' => '/y6NmeRQ2c3b6TvnUhjrxK0Q6eja.jpg 1843',
        'writing-original-screenplay' => '/3yLx5RVbutmXibwH4kvreDShzgy.jpg 1419',
        'actor-in-a-supporting-role' => '/y6NmeRQ2c3b6TvnUhjrxK0Q6eja.jpg 1843',
    ),
    'tt1596363' => array( // The Big Short
        'writing-adapted-screenplay' => '/siLkCkK8dtHUdBBpFeuvmeFC1Za.jpg 1424',
    ),
    'tt1663202' => array( // The Revenant
        'directing' => '/7xI70UCNimXhLi3YWMDNBy1rieA.jpg 1438',
        'actor-in-a-leading-role' => '/c5T8MvWkVlGO1iH0VJRDDQ9GaWM.jpg 1438',
        'cinematography' => '/lIMcopu8JLMNUx9FUeeUHFozMqr.jpg 1438',
        'sound-mixing' => '/uRQAsj7kkphR0m3gz3LWyXtUmem.jpg 1920',
        'costume-design' => '/hEQYZq2CDB2LSJVxxlazdBOKeyW.jpg 1920',
    ),
    'tt2179136' => array( // American Sniper
        'sound-editing' => '/6GnJs1ZnjoemI0CGFbaENub4SRx.jpg 1920',
        'best-picture' => '/3dC12ZlqMIeV2WwMqpwH0LNal3h.jpg 1920',
        'actor-in-a-leading-role' => '/6GnJs1ZnjoemI0CGFbaENub4SRx.jpg 1920',
    ),
    'tt1065073' => array( // Boyhood
        'actress-in-a-supporting-role' => '/mVH9yTLSk2g7RXkpmKCJ4HKijWX.jpg 1920',
    ),
    'tt3316960' => array( // Still Alice
        'actress-in-a-leading-role' => '/h5iN9vuqUE6PdwXEvCGTPULdf8U.jpg 1600',
    ),
    'tt2278388' => array( // The Grand Budapest Hotel
        'art-direction' => '/on8gz9RKl24iLsWpoVx1XQmxJwm.jpg 1920',
        'costume-design' => '/74h48KPfPXcNFwmIGkGJTeMmwHq.jpg 1920',
        'makeup-and-hairstyling' => '/vw7LwVlK95uj2Br88AvdJ9sLP91.jpg 1360',
        'music-original-score' => '/1I0hhNG5KFvAEOMw21f4nr7Kgsi.jpg 1920',
    ),
    'tt2980516' => array( // The Theory of Everything
        'best-picture' => '/mXIysKHoD7nO2T96OF3SA3lzicA.jpg 3840',
    ),
    'tt2582802' => array( // Whiplash
        'actor-in-a-supporting-role' => '/dUsm9Jpr458aK6eHqTDSU25dXbw.jpg 3840',
        'film-editing' => '/eIFzdcJKvQ5h4igYiVIIZyl67pP.jpg 1422',
        'sound-mixing' => '/1rPqyGxKGOFCsVX7E3dW6007zsA.jpg 1422',
    ),
    'tt2024544' => array( // 12 Years a Slave
        'best-picture' => '/1HCo0A5HcPoc25higFwqUzQX3En.jpg 1422',
        'actress-in-a-supporting-role' => '/mqjdAlBJdBS91CBLXMyPtELddp3.jpg 1422',
        'writing-adapted-screenplay' => '/8x0dQ9gSnNuj8Q4rkQxGnEPvMTv.jpg 1422',
        'costume-design' => '/hffoYAoZ846nqG4Bpy2dx66UIuZ.jpg 1422',
    ),
    'tt2358891' => array( // The Great Beauty
        'international-feature-film' => '/hhpkMy6jUkNLpP4iEwXLIDWCmbN.jpg 1458',
    ),
    'tt1602620' => array( // Amour
        'international-feature-film' => '/rceKQKRwS81Q1ehezNw1savL6A9.jpg 1847',
    ),
    'tt1853728' => array( // Django Unchained
        'actor-in-a-supporting-role' => '/1nKlIkYuDPef9R28PlGVjMQHlTA.jpg 2340',
        'writing-original-screenplay' => '/w6Fs4bIje1naeILo9KwAc1Y6bvP.jpg 1422',
        'sound-editing' => '/by7k8LWzRO4zVhwL1TunlwFdbx9.jpg 1422',
    ),
    'tt0443272' => array( // Lincoln
        'actor-in-a-leading-role' => '/xv6ALcLM2HXaVI0AttdXoli1WHP.jpg 1920',
        'art-direction' => '/4SuJHEZ7tjnOvbcfKoUPX7KXRXW.jpg 3840',
        'best-picture' => '/xv6ALcLM2HXaVI0AttdXoli1WHP.jpg 1920',
    ),
    'tt1045658' => array( // Silver Linings Playbook
        'actress-in-a-leading-role' => '/vzLDElP4wnumsWwQ7on97n7HQ0p.jpg 1423',
        'actor-in-a-leading-role' => '/9MC16yuEUKOX8AURbcZYIGuA8rq.jpg 1632',
    ),
    'tt1532503' => array( // Beginners
        'actor-in-a-supporting-role' => '/vy71dcfFnkeYVW97UQDmndwnA8G.jpg 1599',
    ),
    'tt2140371' => array( // Saving Face
        'documentary-short-subject' => '/3Um2EzMnlazFio40mPWN4ZqFGl8.jpg 1920',
    ),
    'tt1655442' => array( // The Artist
        'best-picture' => '/4a3GQp7pPmnih1yG5mW422AfK66.jpg 1440',
        'directing' => '/dj8UFDuOPum2tSh1j9K0yV5BWHM.jpg 1440',
        'actor-in-a-leading-role' => '/4a3GQp7pPmnih1yG5mW422AfK66.jpg 1440',
        'costume-design' => '/dj8UFDuOPum2tSh1j9K0yV5BWHM.jpg 1440',
        'music-original-score' => '/4a3GQp7pPmnih1yG5mW422AfK66.jpg 1440',
    ),
    'tt1454029' => array( // The Help
        'actress-in-a-supporting-role nm0818055' => '/nLNgcEBemCQHZZGvBKeU2R6N0vY.jpg 1848',
    ),
    'tt0780653' => array( // The Wolfman
        'makeup-and-hairstyling' => '/84TdlBEsgGI7cpOB2ATAKpJdUWB.jpg 2926',
    ),
    'tt0878804' => array( // The Blind Side
        'actress-in-a-leading-role' => '/5pOBQuT3MN9gILsVbxhhSvnvmp1.jpg 1920',
    ),
    'tt1313104' => array( // The Cove
        'documentary-feature' => '/daMUy08YMDvS5rBWTAvCX6pKk6x.jpg 1920',
    ),
    'tt0887912' => array( // The Hurt Locker
        'best-picture' => '/7YlciK7YBL4J7xeFx4SEHDb2sE.jpg 1920',
        'directing' => '/vfAc9pwHhAeyxq60oqSGuMSSxX8.jpg 1920',
        'writing-original-screenplay' => '/abH9uPRFJkruqjxR0vZSfs8mbj6.jpg 1920',
        'film-editing' => '/9Ef3YuQLa2hAOGVN9Q7dGwGPsIJ.jpg 1920',
        'sound-mixing' => '/vfAc9pwHhAeyxq60oqSGuMSSxX8.jpg 1920',
        'sound-editing' => '/2JyZ4B3chQbHw94qbukCMNOaTSw.jpg 1920',
    ),
    'tt1305806' => array( // The Secret in Their Eyes
        'international-feature-film' => '/j4ic34iN2eOLXry7FyZyncTfTvo.jpg 1428',
    ),
    'tt1049413' => array( // Up
        'music-original-score' => '/4vGlwhjINx4AJ582tYdVxKHeb8l.jpg 1920',
        'animated-feature-film' => '/eihQ0jD18YMFF9Fs7ebyjOLjKOT.jpg 2048',
        'writing-original-screenplay' => '/7UIP0uLzv5mXNYUasLbjDV6Mawd.jpg 1920',
    ),
    'tt1069238' => array( // Departures
        'international-feature-film' => '/vd9KtkevjWnuEdrJpr26kk7Oyo2.jpg 1844',
    ),
    'tt0864761' => array( // The Duchess
        'costume-design' => '/lsWOx869SbBaeXTFM8omSKkQjoY.jpg 1928',
    ),
    'tt0976051' => array( // The Reader
        'actress-in-a-leading-role' => '/5lUDcKaXOa5aRQfzzBNEtDeqz3K.jpg 3012',
    ),
    'tt0783233' => array( // Atonement
        'music-original-score' => '/3IkDAI3pzmlgQ7xI6jmuf1huOv7.jpg 2000',
        'art-direction' => '/prH7Lmo7V9GuMbhCaDCSa6kvZvs.jpg 3840',
        'best-picture' => '/rqSnN4gsr33Nn1FWhcAGYe3OL9v.jpg 2000',
    ),
    'tt0467406' => array( // Juno
        'writing-original-screenplay' => '/gonWM69lxp7jYZUw07tpC47Gjr9.jpg 1834',
    ),
    'tt0907657' => array( // Once
        'music-original-song' => '/l15IsO2J0cv2gQzSLBUHIqL1W3H.jpg 1920',
    ),
    'tt0408236' => array( // Sweeney Todd The Demon Barber of Fleet Street
        'art-direction' => '/lPiJgycLM7730rjB0yfQl6GXJCf.jpg 1914',
    ),
    'tt0813547' => array( // The Counterfeiters
        'international-feature-film' => '/raoAycmSG2BDI3ttsQtM7MgyAbo.jpg 1920',
    ),
    'tt0443489' => array( // Dreamgirls
        'actress-in-a-supporting-role' => '/1oChrqnYXN1JvoXAtc9VkPn0228.jpg 1477',
        'sound-mixing' => '/1oChrqnYXN1JvoXAtc9VkPn0228.jpg 1477',
    ),
    'tt0366548' => array( // Happy Feet
        'animated-feature-film' => '/gslz5W7tbg2TiduljRuqSsJ3t9A.jpg 3089',
    ),
    'tt0498380' => array( // Letters from Iwo Jima
        'sound-editing' => '/AeIfUfcKOc09WnSfPS5ic7T6Pny.jpg 2800',
    ),
    'tt0449059' => array( // Little Miss Sunshine
        'actor-in-a-supporting-role' => '/yWUQqtJpoIqKvLCpskxcJbzPo6w.jpg 2132',
        'writing-original-screenplay' => '/jUL2n5PU4Jj5Eu5MpM8QUnq4gk.jpg 2244',
    ),
    'tt0422720' => array( // Marie Antoinette
        'costume-design' => '/uGcoj3DVdhfE2r8O0saOzUge7yI.jpg 1849',
    ),
    'tt0383574' => array( // Pirates of the Caribbean: Dead Man's Chest
        'visual-effects' => '/5lyQSitDNUDvGpm1rYt3DFoGNzM.jpg 1422',
        'art-direction' => '/6sd1ueYYpxHTuoo2n9CBkLJ0Hk4.jpg 1920',
    ),
    'tt0407887' => array( // The Departed
        'best-picture' => '/37nMVOAVtUwhyfgsszkFWcQkBMP.jpg 3840',
        'directing' => '/vVLagApbOIGXgkRhyMheV4Oyqoj.jpg 1417',
        'writing-adapted-screenplay' => '/j9osZTdXKCymYbgwQ1h1ouqJFcE.jpg 1417',
        'film-editing' => '/37nMVOAVtUwhyfgsszkFWcQkBMP.jpg 3840',
    ),
    'tt0455590' => array( // The Last King of Scotland
        'actor-in-a-leading-role' => '/lLWz9wBMwYy1YGzpa5tq9bHvCpZ.jpg 1920',
    ),
    'tt0405094' => array( // The Lives of Others
        'international-feature-film' => '/g11nKgir3nIhlG2gIDWIvJeR4fz.jpg 1920',
    ),
    'tt0379725' => array( // Capote
        'actor-in-a-leading-role' => '/qactALW5v4lpgxzYn2fow0aNIrX.jpg 2080',
    ),
    'tt0428803' => array( // March of the Penguins
        'documentary-feature' => '/s9Go6t2JgNMAHNizq2zhm3oqSeU.jpg 1500',
    ),
    'tt0365737' => array( // Syriana
        'actor-in-a-supporting-role' => '/b4rp93SpSWONJ3b3z05o8eNtNqC.jpg 1406',
    ),
    'tt0358273' => array( // Walk the Line
        'actress-in-a-leading-role' => '/sh65otZzuyMMPIGBbWd3BxiA4Ys.jpg 1980',
        'costume-design' => '/sh65otZzuyMMPIGBbWd3BxiA4Ys.jpg 1980',
    ),
    'tt0312004' => array( // Wallace & Gromit in The Curse of the Were-Rabbit
        'animated-feature-film' => '/a6MImmLQl3RUZtnhd4c1mCREAZh.jpg 3000',
    ),
    'tt0338013' => array( // Eternal Sunshine of the Spotless Mind
        'writing-original-screenplay' => '/nkKLuYPUgxhFC3IjruWXSOy8zeT.jpg 1920',
    ),
    'tt0339291' => array( // Lemony Snicket's A Series of Unfortunate Events
        'makeup-and-hairstyling' => '/taMknIpylHBKr6tZ9wrcJ98o3kD.jpg 1280',
        'art-direction' => '/qjxU9e6C0GcYTWgg5nHWABrBu6C.jpg 1920',
        'music-original-score' => '/qjxU9e6C0GcYTWgg5nHWABrBu6C.jpg 1920',
    ),
    'tt0405159' => array( // Million Dollar Baby
        'best-picture' => '/3T6xtAcb60SmyVAja6aoZAccSR6.jpg 2194',
        'directing' => '/3T6xtAcb60SmyVAja6aoZAccSR6.jpg 2194',
        'actress-in-a-leading-role' => '/3T6xtAcb60SmyVAja6aoZAccSR6.jpg 2194',
        'actor-in-a-supporting-role' => '/mqthjNTF0AYf2cMVX6nwVPqL8Ce.jpg 2191',
    ),
    'tt0375063' => array( // Sideways
        'writing-adapted-screenplay' => '/xJguMUusLHJsdHuys79jdR1djwf.jpg 1787',
    ),
    'tt0316654' => array( // Spider-Man 2
        'visual-effects' => '/13hWMoGyDaWk5Vh3oRbr2emOyIm.jpg 1920',
        'sound-mixing' => '/9OMNK3jt8uA3PP2IpIUkWCrlJ7t.jpg 1920',
    ),
    'tt0317705' => array( // The Incredibles
        'sound-editing' => '/lNvvQI73V7YtBcblZdantgEuZR9.jpg 2844',
        'animated-feature-film' => '/1kM0E8oc6gndjCMW64a4hk7TB0L.jpg 2844',
    ),
    'tt0318462' => array( // The Motorcycle Diaries
        'music-original-song' => '/bqqaqerHeLGr6Sz7jPt3Wrb7wPs.jpg 1849',
    ),
    'tt0388534' => array( // Wasp
        'short-film-live-action' => '/qQ6svXtsHrNyHyuza5dgvN4RGjX.jpg 1920',
    ),
    'tt0266543' => array( // Finding Nemo
        'animated-feature-film' => '/jpnwNUmph2nFzLYXhD91Xe8DYhd.jpg 1920',
        'music-original-score' => '/bvpI11RJbE6lHSWCrhvNC1S1MtO.jpg 1920',
    ),
    'tt0335266' => array( // Lost in Translation
        'writing-original-screenplay' => '/8a84dxIE1QAeQMyNCaBPViYQqgx.jpg 1844',
    ),
    'tt0327056' => array( // Mystic River
        'actor-in-a-leading-role' => '/rGMyjQm1c8M2tBnTCiAMyhezI7k.jpg 3840',
        'actor-in-a-supporting-role' => '/mls9x1B7VTLvg1EB0hP5NLU3Npj.jpg 3840',
    ),
    'tt0317910' => array( // The Fog of War
        'documentary-feature' => '/yXlTEIlrsq0bHHs03gP63xgbYC9.jpg 2560',
    ),
    'tt0298203' => array( // 8 Mile
        'music-original-song' => '/ffVwc24TPfH1cBHepU5vnzXuOjQ.jpg 1440',
    ),
    'tt0310793' => array( // Bowling for Columbine
        'documentary-feature' => '/eqfjDHmCIqvo799Nr1sAgQfNG55.jpg 1280',
    ),
    'tt0299658' => array( // Chicago
        'best-picture' => '/zXfiFz8KgB8bLcwpiLkOhIob2i0.jpg 1842',
        'actress-in-a-supporting-role nm0001876' => '/7KCRAcfTOX7HZEsDX09DGgunrQU.jpg 1350',
        'film-editing' => '/zXfiFz8KgB8bLcwpiLkOhIob2i0.jpg 1842',
        'art-direction' => '/kJ1Hrev4gcI8BHfoMYct549jLLd.jpg 1842',
        'costume-design' => '/okFfXhjgXna3DfAFEiACmnrfgrR.jpg 1842',
        'sound-mixing' => '/uJ5QgsbeYJ3ahh0M92kuR0eHH5Z.jpg 1842',
    ),
    'tt0257044' => array( // Road to Perdition
        'cinematography' => '/iQdrJjllYhytkB9z22b7g8Awt46.jpg 1280',
        'music-original-score' => '/iQdrJjllYhytkB9z22b7g8Awt46.jpg 1280',
    ),
    'tt0253474' => array( // The Pianist
        'directing' => '/43qoaxPabvW2cDDI60Dam6mHV0K.jpg 1920',
        'actor-in-a-leading-role' => '/4ThJ8Xa6Y4u1yUr8eKUpBg79Vng.jpg 2895',
        'writing-adapted-screenplay' => '/giYF7lVVxDrMTsHCPVleLotmEfL.jpg 1280',
    ),
    'tt0268978' => array( // A Beautiful Mind
        'best-picture' => '/12YDmBPMNctrUtsk98BYaQcpMAw.jpg 2923',
        'directing' => '/pRBBy46A54eiayd8zPbGOz2yKcH.jpg 1920',
        'actress-in-a-supporting-role' => '/3Pm3wFux0qdUeh3sJPG0gCSTL1u.jpg 1920',
        'writing-adapted-screenplay' => '/wDWisx04fsXeTqGkz3sdMXsoWmz.jpg 2896',
    ),
    'tt0265086' => array( // Black Hawk Down
        'film-editing' => '/aS6FMtE0RaQBgWakaiPrP8HYU39.jpg 1424',
        'sound-mixing' => '/hckkrrbOaYzDdcqmxX5MDGBcEXc.jpg 2837',
    ),
    'tt0280707' => array( // Gosford Park
        'writing-original-screenplay' => '/oi86omafzjoSTXlAMzakEP1enSK.jpg 1454',
        'directing' => '/r8RsgM5oeeWRd9WY8TWMvF5BohA.jpg 3840',
    ),
    'tt0285742' => array( // Monster's Ball
        'actress-in-a-leading-role' => '/3HHDQVaJH86qxnLa1wRRtZfgCrK.jpg 1920',
    ),
    'tt0213149' => array( // Pearl Harbor
        'sound-editing' => '/guNXxYETAQxVGZbkgtok79xCeFN.jpg 2840',
        'sound-mixing' => '/qoVbBQ7hrSKGiXPV3Z9sNoNmzKO.jpg 2840',
        'music-original-song' => '/guNXxYETAQxVGZbkgtok79xCeFN.jpg 2840',
    ),
    'tt0139654' => array( // Training Day
        'actor-in-a-leading-role' => '/kEyeS9bNh8swCV8unOUHRSou0eU.jpg 1281',
    ),
    'tt0170016' => array( // Dr. Seuss' How the Grinch Stole Christmas
        'makeup-and-hairstyling' => '/bqVNIuHYME4jgPi4dUz8DMUJ1UV.jpg 1846',
    ),
    'tt0172495' => array( // Gladiator
        'best-picture' => '/11Nc1edpNxn2lpm8a2XuTVkTH8C.jpg 1458',
        'actor-in-a-leading-role' => '/2oftBOKdWEmcWI9u8l0KqiiMtDA.jpg 1280',
        'costume-design' => '/mFGqoFE80P8ZJmYrOCuagvCel6V.jpg 1920',
        'sound-mixing' => '/r7PxpRoU7MPanaFL11vdfnJq3Fz.jpg 1920',
        'visual-effects' => '/onUnPIqSDVLqpOIfJ6KiaSWfN9v.jpg 2195',
    ),
    'tt0141926' => array( // U-571
        'sound-editing' => '/drMnoqyMrJR52kNQ7FFGP2WnB23.jpg 1920',
        'sound-mixing' => '/drMnoqyMrJR52kNQ7FFGP2WnB23.jpg 1920',
    ),
    'tt0185014' => array( // Wonder Boys
        'music-original-song' => '/oEjUmhmTk6VzzVXe0FeaQJi8xy0.jpg 1280',
    ),
    'tt0185125' => array( // All about My Mother
        'international-feature-film' => '/kfprjADfXkZ5U3iQPm9ePPjgJuv.jpg 1451',
    ),
    'tt0171804' => array( // Boys Don't Cry
        'actress-in-a-leading-role' => '/v7fcEKmtcV98Nj6sq4IA7OLCxc9.jpg 1842',
    ),
    'tt0207639' => array( // The Old Man and the Sea
        'short-film-animated' => '/mCcdLbGIve1RLGir7yJ9ACy2L7D.jpg 1280',
    ),
    'tt0120802' => array( // The Red Violin
        'music-original-score' => '/lWoIa8af8e6SYMMQVjvzWLnRoW.jpg 1280',
    ),
    'tt0120684' => array( // Gods and Monsters
        'writing-adapted-screenplay' => '/fpxIMFECZ8IuuUn18GwOy4h1oBd.jpg 1920',
    ),
    'tt0138097' => array( // Shakespeare in Love
        'best-picture' => '/eDxx6D3pyhMzRsCGOp2CRjxmov.jpg 3113',
        'actress-in-a-leading-role' => '/whZOmh7PCeczQX4Cclu8VmCpf8r.jpg 3116',
        'actress-in-a-supporting-role' => '/Aa8LjCKoCQfxL4ugzaIvLjMelKk.jpg 3113',
        'writing-original-screenplay' => '/tIzVZtRYCGsxSefEWCERJZf8Ieg.jpg 3113',
        'art-direction' => '/AaJP6wgkdfEztdZnmIKXLKTGlX9.jpg 3113',
        'costume-design' => '/5HDaSHvdyopjvu5WTBpnWZfFBQo.jpg 3113',
        'music-original-song-score-or-adaptation-score' => '/2P5o1sdNd1k42o7PNdNoAy9HrWZ.jpg 3116',
    ),
    'tt0120889' => array( // What Dreams May Come
        'visual-effects' => '/f0FYWhuj0ukUJ767DkudIfrwXNG.jpg 2278',
    ),
    'tt0119822' => array( // As Good as It Gets
        'actor-in-a-leading-role' => '/iDbP5vJ5VTYp1nVBmVWj99u4EW6.jpg 2903',
        'actress-in-a-leading-role' => '/a1XKTTiZ9GC4MWZRpg0g6UO9Jjp.jpg 2861',
    ),
    'tt0119448' => array( // Character
        'international-feature-film' => '/3JToBFZhdN2iC5DHNrU4a5vdgN4.jpg 1280',
    ),
    'tt0119561' => array( // The Long Way Home
        'documentary-feature' => '/mGv50B0btwT6uW4PnXjujMIoNij.jpg 1920',
    ),
    'tt0116250' => array( // Evita
        'music-original-song' => '/5QYKpHUfwfsjAm65TVre9qMklMc.jpg 1422',
        'film-editing' => '/5QYKpHUfwfsjAm65TVre9qMklMc.jpg 1422',
        'sound-mixing' => '/5QYKpHUfwfsjAm65TVre9qMklMc.jpg 1422',
    ),
    'tt0116282' => array( // Fargo
        'actress-in-a-leading-role' => '/lKJRnZu5WEzWcZhxF3ugscy632p.jpg 3680',
        'writing-original-screenplay' => '/lEoLYXbQGtBL3LSFOhTtsmzCLui.jpg 3691',
    ),
    'tt0116629' => array( // Independence Day
        'visual-effects' => '/iNJgJxXaEmCVLqSKBezGDbPQgvZ.jpg 2859',
    ),
    'tt0116695' => array( // Jerry Maguire
        'actor-in-a-supporting-role' => '/rBqPhZNywnRFPDPZNRMyPdOhwA6.jpg 1920',
    ),
    'tt0116790' => array( // Kolya
        'international-feature-film' => '/xkcE1A0EvQbwyHjfi8tyPQOKsQu.jpg 1920',
    ),
    'tt0117631' => array( // Shine
        'actor-in-a-leading-role' => '/m6Sre6n4c2Onk5ql7CVTsl369yx.jpg 2860',
    ),
    'tt0117666' => array( // Sling Blade
        'writing-adapted-screenplay' => '/w9pbBLBokSUqCqP2Xwt6TWFukbN.jpg 3840',
    ),
    'tt0116209' => array( // The English Patient
        'best-picture' => '/x88CxWq4WuF8KwVwyPuIb9krhyV.jpg 1447',
        'actress-in-a-supporting-role' => '/vwTEt1Z4NvldxpqLyyh6pYeyXxV.jpg 2208',
        'cinematography' => '/pUdfjcN9qR1oBQKLBmItLTTVuHN.jpg 2123',
        'film-editing' => '/x88CxWq4WuF8KwVwyPuIb9krhyV.jpg 1447',
        'art-direction' => '/baYnOynj50kYVFygfO9TFwwLqVE.jpg 3840',
        'costume-design' => '/bkUtTZ1NqVz2B0HwJBc7SsNAMon.jpg 2208',
        'music-original-score' => '/82kzQIAGtic6tjnsljlh9z47LM9.jpg 2114',
        'sound-mixing' => '/lyXw1CB5HkzJZ3ZwhtsGvvodXZS.jpg 2121',
    ),
    'tt0116409' => array( // The Ghost and the Darkness
        'sound-editing' => '/tIzGv8UFTJUNgt8bl6qrkgOaNbn.jpg 1622',
    ),
    'tt0118147' => array( // When We Were Kings
        'documentary-feature' => '/lFmADSzdKz1WmDk8wm0hnaDmYoz.jpg 1600',
    ),
    'tt0112691' => array( // A Close Shave
        'short-film-animated' => '/bBdjOKk800X8gc4nez7G34PfIPD.jpg 1808',
    ),
    'tt0112379' => array( // Antonia's Line
        'international-feature-film' => '/dc3ihzc4PWwxmZAZGR5k1NmRhEF.jpg 1280',
    ),
    'tt0112573' => array( // Braveheart
        'best-picture' => '/1xkIXoYPAJtfUlgwKA8LgGykuEg.jpg 1920',
        'directing' => '/xRooZvuQPIc1zdIZqJM1oYT67HD.jpg 1920',
        'cinematography' => '/lyFRaYu8aCfQbAIYaZ1gNQOKsc4.jpg 3840',
        'makeup-and-hairstyling' => '/1xkIXoYPAJtfUlgwKA8LgGykuEg.jpg 1920',
        'sound-editing' => '/q4OHNFGSdlGrN1Jf3YNCRvsQff9.jpg 3840',
        'sound-mixing' => '/q4OHNFGSdlGrN1Jf3YNCRvsQff9.jpg 3840',
    ),
    'tt0113819' => array( // Mighty Aphrodite
        'actress-in-a-supporting-role' => '/7Ok4CAfJlrakXeOvtqmZHC2guvb.jpg 1280',
    ),
    'tt0114272' => array( // Restoration
        'art-direction' => '/dOkWtuOkxTTHy4DOY45WQEK3nHc.jpg 3840',
        'costume-design' => '/kWByFhXVW7GBIGRKSIGF4ilzUKG.jpg 3840',
    ),
    'tt0114388' => array( // Sense and Sensibility
        'writing-adapted-screenplay' => '/fyicq61SnrkfBpfFVPAoQ0PJ2Zt.jpg 3687',
    ),
    'tt0110877' => array( // The Postman (Il Postino)
        'music-original-score' => '/A1UfpBEwqK7sYZZlVURBhf3UpfW.jpg 1280',
    ),
    'tt0109306' => array( // Blue Sky
        'actress-in-a-leading-role' => '/2n6WcnB0rPzcmV3qpjL0tO0FSbh.jpg 2048',
    ),
    'tt0110322' => array( // Legends of the Fall
        'cinematography' => '/eVIuBKpeLB8rkozkj8bVmxDuAsp.jpg 1280',
    ),
    'tt0111257' => array( // Speed
        'sound-mixing' => '/uQ9Zxzo53jCnfa4WQ5rSIOTg1Ys.jpg 2244',
        'sound-editing' => '/j9pBK7OkdySkjA5ux76Dr6fUzjy.jpg 2240',
    ),
    'tt0109045' => array( // The Adventures of Priscilla, Queen of the Desert
        'costume-design' => '/6396muFzlVHqRODZhaURSTQsyCF.jpg 1280',
    ),
    'tt0111486' => array( // Trevor
        'short-film-live-action' => '/c1Y3gaJzJJizv4dReefP2rcbZ58.jpg 1280',
    ),
    'tt0103791' => array( // Belle Epoque
        'international-feature-film' => '/g75jcU6J5PootqNOpRooXKZpDcG.jpg 1282',
    ),
    'tt0108056' => array( // Black Rider (Schwarzfahrer)
        'short-film-live-action' => '/scAF92Vlw5MBvo9LesJNN9lsBs.jpg 1280',
    ),
    'tt0107614' => array( // Mrs. Doubtfire
        'makeup-and-hairstyling' => '/rNpX5aSQf380n3PX2VMGczZPthu.jpg 3600',
    ),
    'tt0108052' => array( // Schindler's List
        'best-picture' => '/gXvNfaetPlZt3PUPsBFcfZuoUFe.jpg 3200',
        'directing' => '/yvw5r9t9qDQds1yZLykkROQe7PG.jpg 1849',
        'writing-adapted-screenplay' => '/rOcGMtqh0QMcgD7lWjUaWBuoO4S.jpg 1840',
        'cinematography' => '/sSnHKCGwRZpMn2HkyqHK1kuuoPP.jpg 1849',
        'film-editing' => '/yI28ehHwjb5fWRZt7MbzfEz9kG7.jpg 1920',
        'art-direction' => '/9HWSZCTetHD0ikqNE1ZaoeGKeVv.jpg 2895',
        'music-original-score' => '/xCXiRlUo2Jc7lqx9CXTWUwVRYMO.jpg 1849',
    ),
    'tt0106977' => array( // The Fugitive
        'actor-in-a-supporting-role' => '/bRaMGZ9e0AUgOW3VcqE1OluS3yJ.jpg 2898',
        'music-original-score' => '/1on9lad7zZelNoWF5OiCNm0HDdJ.jpg 1920',
        'sound-editing' => '/bsAWpWooxc9qFnbEJltB9cvmh2I.jpg 3840',
        'sound-mixing' => '/jcto8imKFER2YHZaVaTBDZafdI8.jpg 1920',
    ),
    'tt0108598' => array( // The Wrong Trousers
        'short-film-animated' => '/qy3UISPSIIapHpmOEa7STE9F9JU.jpg 1920',
    ),
    'tt0104070' => array( // Death Becomes Her
        'visual-effects' => '/uoObf2mI755HVgNWxw3PH8ZIQMV.jpg 2852',
    ),
    'tt0104507' => array( // Indochine
        'international-feature-film' => '/fKiOw4Y739FXe8tpmdb2Vvam60C.jpg 1537',
    ),
    'tt0104952' => array( // My Cousin Vinny
        'actress-in-a-supporting-role' => '/a8WdoQXQs8C2x7wh2XK3GZiLW8J.jpg 1849',
    ),
    'tt0105323' => array( // Scent of a Woman
        'actor-in-a-leading-role' => '/7x1HHR2rcyTGfQPz6rLN888RETd.jpg 2860',
    ),
    'tt0104036' => array( // The Crying Game
        'writing-original-screenplay' => '/lEUkhRx678bSlG2KAzJlJVgawI0.jpg 3335',
    ),
    'tt0104691' => array( // The Last of the Mohicans
        'sound-mixing' => '/rmfpYrlpa5mHaxOvnwLTO1myTmk.jpg 1920',
    ),
    'tt0101587' => array( // City Slickers
        'actor-in-a-supporting-role' => '/rWQpvfOgSmVUxrvFmH4QmtDaJOH.jpg 1920',
    ),
    'tt0102426' => array( // Mediterraneo
        'international-feature-film' => '/8xkYZIkrlwXNBmDnFx6fBTFSGei.jpg 1920',
    ),
    'tt0101889' => array( // The Fisher King
        'actress-in-a-supporting-role' => '/hZ1gXAMQ59MMadvZKQoaH7XAOwe.jpg 3840',
    ),
    'tt0102926' => array( // The Silence of the Lambs
        'best-picture' => '/mbOx1wxMLikzwWUO9TKAcFIy6op.jpg 3840',
        'directing' => '/5XY6MsGlDVLoQqNH9AWllDRgu93.jpg 3840',
        'actor-in-a-leading-role' => '/8HZgoLExCTFOVRPndUnW4FjZZLf.jpg 1847',
        'actress-in-a-leading-role' => '/jZoFYLy7VaH1XhPLSRoUmuO809f.jpg 1920',
        'writing-adapted-screenplay' => '/v78H7jXVKKOY5hcYeJ76LsieByT.jpg 1600',
    ),
    'tt0103074' => array( // Thelma & Louise
        'writing-original-screenplay' => '/dFzMt7lJYwDMnOejlxIiPYnCW76.jpg 1600',
    ),
    'tt0099334' => array( // Cyrano de Bergerac
        'costume-design' => '/h6ejZh3NkdHEVdOfuEzohzO6hB8.jpg 1788',
    ),
    'tt0099348' => array( // Dances With Wolves
        'best-picture' => '/44Ntdh1CuV83bkBRq8zOUeS3O0P.jpg 1280',
        'directing' => '/5TXbFJ5KDzqSNI6Qd0BFaX8DE6N.jpg 1280',
        'writing-adapted-screenplay' => '/9nPCz6ajTpCaatuAG7OUHCXfjYZ.jpg 1280',
        'cinematography' => '/5TXbFJ5KDzqSNI6Qd0BFaX8DE6N.jpg 1280',
        'film-editing' => '/5nn5riOvjT8XYsP3XyK4FxgzEaH.jpg 1280',
        'music-original-score' => '/kAMjxXlqT34kECewEVxcRrnhEqm.jpg 1280',
        'sound-mixing' => '/kAMjxXlqT34kECewEVxcRrnhEqm.jpg 1280',
    ),
    'tt0099685' => array( // Good Fellas
        'actor-in-a-supporting-role' => '/qfZ1l7ySLkkveCg5btB9G6QmYXg.jpg 1920',
    ),
    'tt0100157' => array( // Misery
        'actress-in-a-leading-role' => '/5qQVtijR0IiBaRD2Ujx3baU58jh.jpg 1846',
    ),
    'tt0096895' => array( // Batman
        'art-direction' => '/sK9Qb956Uh2dt7ynTX5OD1yjV9e.jpg 1920',
    ),
    'tt0095765' => array( // Cinema Paradiso
        'international-feature-film' => '/kinOKufC8g1txcIA37PN5CZM9bS.jpg 1342',
    ),
    'tt0097165' => array( // Dead Poets Society
        'writing-original-screenplay' => '/etANdVB0mizeI1L4b4wo7aTiwCU.jpg 1920',
    ),
    'tt0097576' => array( // Indiana Jones and the Last Crusade
        'sound-editing' => '/oVSYCcPpzN1jtag7u1DY1lfDnEc.jpg 3840',
    ),
    'tt0094721' => array( // Beetlejuice
        'makeup-and-hairstyling' => '/46fc09qRnuWkFiY11t2Eu63muvU.jpg 1920',
    ),
    'tt0094947' => array( // Dangerous Liaisons
        'writing-adapted-screenplay' => '/4jEibtxtvPgRtqGZEOCy1IZTxwV.jpg 1600',
        'art-direction' => '/iUdaHwZfKRkZrbHUZXhhMRMsjuC.jpg 1920',
        'costume-design' => '/jnOmyBDuIRFIG7w50SXasB3pR1H.jpg 1920',
    ),
    'tt0093713' => array( // Pelle the Conqueror
        'international-feature-film' => '/qOYrgrSFS9lxNsasyRzVH3xf6wM.jpg 1280',
    ),
    'tt0094608' => array( // The Accused
        'actress-in-a-leading-role' => '/bA0xg9yuy49jyatXEGgWJF0elvP.jpg 1920',
    ),
    'tt0092603' => array( // Babette's Feast
        'international-feature-film' => '/3VHoVqWQhe8P6j3Fb01KQGykYU1.jpg 1280',
    ),
    'tt0092890' => array( // Dirty Dancing
        'music-original-song' => '/wp6goKvQEa56i0rEFEjbBWLubZG.jpg 3691',
    ),
    'tt0093870' => array( // RoboCop
        'special-achievement-award-sound-effects-editing' => '/47EHnA15N8xH8cVbVxNKQz8Ug5o.jpg 3688',
        'sound-mixing' => '/lRAXqSFLH1793lKB13OSGH3bsk8.jpg 3688',
    ),
    'tt0093389' => array( // The Last Emperor
        'best-picture' => '/viSQwjHmrMUBHG5Kfr2CMIRp6FW.jpg 1600',
        'directing' => '/wFN8rO2f2kBJigeFRpeuZcpVhYx.jpg 1600',
        'writing-adapted-screenplay' => '/4DZjveXb6NbMzPSbFZK05px2ytW.jpg 1694',
        'cinematography' => '/eq26m11eG8XRkYzQurS9ySx2nNk.jpg 1920',
        'film-editing' => '/7DVpLcxI41xcJqAV6aArMP56rOO.jpg 2265',
        'art-direction' => '/aZMb7HeWV0KHEXx5szg23xegY4X.jpg 3840',
        'costume-design' => '/qhMgVvZHThQOlw0PrprazaIjINr.jpg 1694',
        'music-original-score' => '/aZMb7HeWV0KHEXx5szg23xegY4X.jpg 3840',
        'sound-mixing' => '/k1ITLEm7mM8wTYM7XxzAczOTfH1.jpg 1920',
    ),
    'tt0090557' => array( // 'Round Midnight
        'music-original-score' => '/6IvBCwFURkfyNrclBY5HDKd3fED.jpg 1600',
    ),
    'tt0091867' => array( // A Room with a View
        'writing-adapted-screenplay' => '/oBr566IWpMqqZHrI0l44H8yBpy9.jpg 1792',
        'art-direction' => '/i0ko55DelAu5DsLMCd8rt0ctprH.jpg 1791',
        'costume-design' => '/g7bpZRklXZ44fFsOsnXPp391kHA.jpg 1920',
    ),
    'tt0091167' => array( // Hannah and Her Sisters
        'actor-in-a-supporting-role' => '/qMNkSA6Oiy4X5AjRbFQk5k9Ktxb.jpg 1280',
        'actress-in-a-supporting-role' => '/w4ngNcuxqaXVQyeebYKTvrI63KS.jpg 1848',
        'writing-original-screenplay' => '/soPrgzwIKU0WSBK5EPijwHw2WLa.jpg 1500',
    ),
    'tt0091763' => array( // Platoon
        'best-picture' => '/5hRvPi8z7XaGQJi1OZ3QKyJiAaA.jpg 2999',
        'film-editing' => '/eNADUE0np4JOQRhePh8QsMy7fjC.jpg 3676',
        'sound-mixing' => '/lvclLQKv4WZDZP7fyhZ4icAD18j.jpg 1842',
    ),
    'tt0090863' => array( // The Color of Money
        'actor-in-a-leading-role' => '/4gDyvZ2RRSO2maI6YoqXZ7Tgzvp.jpg 1849',
    ),
    'tt0091064' => array( // The Fly
        'makeup-and-hairstyling' => '/wSNaFl7pM5lOBj063OO0H4NMdjE.jpg 1920',
    ),
    'tt0088763' => array( // Back to the Future
        'sound-editing' => '/qAhyyHIxgNX6cb9iJlVw7SkqICN.jpg 1920',
    ),
    'tt0089424' => array( // Kiss of the Spider Woman
        'actor-in-a-leading-role' => '/ezmzlTQ6fPnjWXme1WoFBK3Euwb.jpg 1849',
    ),
    'tt0089560' => array( // Mask
        'makeup-and-hairstyling' => '/zw9GcDRE5apZ7R8O2zJsQu1Vvkd.jpg 2907',
    ),
    'tt0089881' => array( // Ran
        'costume-design' => '/lMuV9Ba9CQDewoUyO9hPs8Kq4je.jpg 1842',
    ),
    'tt0089276' => array( // The Official Story
        'international-feature-film' => '/hylCSC0hxdENA5MSKFFRlNdnYlp.jpg 1280',
    ),
    'tt0090319' => array( // White Nights
        'music-original-song' => '/nslaYodheZsVreDQfeu8qgEdr02.jpg 1920',
    ),
    'tt0087892' => array( // A Passage to India
        'actress-in-a-supporting-role' => '/52KQtp2h65WckPdU058loM6Xom.jpg 3840',
        'music-original-score' => '/xDChCAkwilXNfgihk2bx75kiiPN.jpg 1920',
        'writing-adapted-screenplay' => '/cZoInFhDMBG4sBaa6OMLfjqAa8W.jpg 1280',
    ),
    'tt0086879' => array( // Amadeus
        'best-picture' => '/7ZGbc6mBw4WSmJmHehag2lj9mnj.jpg 3840',
        'directing' => '/d8iKHr5wTQepxeUReFbHcrhIBdt.jpg 3840',
        'actor-in-a-leading-role nm0000719' => '/9e0M2DJ3nt4SnX8cPrGvtwMdsKP.jpg 3840',
        'writing-adapted-screenplay' => '/boWbukITJhs7PaM4lOwVEDsPMsi.jpg 1280',
        'art-direction' => '/9JQS5Z2GGL58JUBskKWeugJaL40.jpg 3840',
        'costume-design' => '/x3MlSdUcNOO5yrg0oPaeOpQXEaV.jpg 3317',
        'makeup-and-hairstyling' => '/xj6SY1P4SDxz1V9EqJqr8Zxatqo.jpg 3292',
        'sound-mixing' => '/wc0h0e3KnJpd2UFKhOBgyTd5dQM.jpg 3840',
    ),
    'tt0087469' => array( // Indiana Jones and the Temple of Doom
        'visual-effects' => '/kRKm4C2UKk2exbib9iqi2ZKmv09.jpg 3840',
    ),
    'tt0087957' => array( // Purple Rain
        'music-original-song-score-or-adaptation-score' => '/90lLSWbVgdrzNFanSH7up9QvTc0.jpg 1920',
    ),
    'tt0088414' => array( // The Woman in Red
        'music-original-song' => '/MDMaLSzrfB8tJHEfT7x6NXzKeE.jpg 3840',
    ),
    'tt0083922' => array( // Fanny & Alexander
        'cinematography' => '/nDajpeNEaWyzc9kM8nSKKHdW4Nn.jpg 1600',
        'art-direction' => '/hCDggFz2Z9CZrVTCDIil92D2v9X.jpg 1600',
        'costume-design' => '/rRXy36CjEfDiaFu0kGleMbkiwQj.jpg 2848',
        'international-feature-film' => '/gW6RObeIT51uCTb5DvfU39cDusF.jpg 1920',
        'writing-original-screenplay' => '/cSEEx6OXjMy5hMYgFTvKWK1Xv5u.jpg 1600',
    ),
    'tt0085549' => array( // Flashdance
        'music-original-song' => '/6CKJHWleHxs9BKccJB0Lwmb1JhY.jpg 1920',
    ),
    'tt0086190' => array( // Return of the Jedi
        'special-achievement-award-visual-effects' => '/tisGfe9HgrLo2EXx47t523DmOQq.jpg 2841',
    ),
    'tt0086425' => array( // Terms of Endearment
        'best-picture' => '/4U8p63YICZ6IymoKRBzz4rNoyug.jpg 3840',
        'directing' => '/5EG3RmLmKUylyospU70NbWoeTEl.jpg 2460',
        'actress-in-a-leading-role nm0000511' => '/qat1evvLMPjbOdKd5Q8MlWD9vTX.jpg 1920',
        'actor-in-a-supporting-role nm0000197' => '/sN42Dq2waNKpmr8c7SYhlaQY1rb.jpg 1961',
        'writing-adapted-screenplay' => '/9dJbZGTCRVzbir5zQuwiw0o2AWP.jpg 1920',
        'sound-mixing' => '/sN42Dq2waNKpmr8c7SYhlaQY1rb.jpg 1961',
    ),
    'tt0086619' => array( // Yentl
        'music-original-song-score-or-adaptation-score' => '/zsLWu3PaUcEPkuHbDVHbSKynUdm.jpg 1920',
    ),
    'tt0083866' => array( // E.T. The Extra-Terrestrial
        'sound-mixing' => '/rMYOdhXIpvFhHGE1iouDIKtn7Bi.jpg 1849',
        'sound-editing' => '/kfBOyfl8slbgd29DbeQcK5jVvnS.jpg 1849',
        'visual-effects' => '/iUe9UGSuPrCN1FWcxuuvOHYLlsu.jpg 1849',
        'best-picture' => '/wGVWMeXfczvEuhijWXNhmk7Cwef.jpg 3840',
        'cinematography' => '/jS66oVwfHcBIcbdV0lY8UZIXsjN.jpg 3840',
        'music-original-score' => '/unt7OmVj7odfUrMzBDSfzm5uJDO.jpg 1963',
    ),
    'tt0083987' => array( // Gandhi
        'best-picture' => '/mWX0pGHqQCurDH3YBDgkXzUfqOH.jpg 3840',
        'directing' => '/8j8ftVZskP47dRMY4k6YOsuxDON.jpg 3840',
        'actor-in-a-leading-role' => '/4AdH02MzE4eEG3xBR5jY8gxmdup.jpg 1920',
        'writing-original-screenplay' => '/yEkjBFgWvK6EG9kY6bjhg4sZ4jz.jpg 3840',
        'film-editing' => '/uX64OVFPyK6V6dOD1bQ84cuYaYe.jpg 3840',
        'art-direction' => '/3PfIfAUzRWYri6nnm8AgjyQePd7.jpg 1600',
        'costume-design' => '/gWSRifSNIqsqcrtxEKm66MzSrsy.jpg 3840',
        'cinematography' => '/5wWaJtrNSbmTWbKVXRGypqXXpA8.jpg 3840',
    ),
    'tt0084118' => array( // If You Love This Planet
        'documentary-short-subject' => '/spwI8U3mtjDObkDv4po0vHMMpen.jpg 1280',
    ),
    'tt0084335' => array( // Missing
        'writing-adapted-screenplay' => '/hbMTmk3R1vrAD6MNUQjFHR9iF4E.jpg 1846',
    ),
    'tt0084707' => array( // Sophie's Choice
        'actress-in-a-leading-role' => '/qSSVrHkTBctzkuvECwAVlw6Hv2q.jpg 2861',
    ),
    'tt0084865' => array( // Victor/Victoria
        'music-original-song-score-or-adaptation-score' => '/kc9nripU9pjHft3zgoZstbbC7XU.jpg 1422',
        'costume-design' => '/nvGDWOldsgujV6A8oTREgxvtBdE.jpg 1422',
    ),
    'tt0082010' => array( // An American Werewolf in London
        'makeup-and-hairstyling' => '/TJf0TvC0OniJwSVhPItq6d9wlL.jpg 1845',
    ),
    'tt0082979' => array( // Reds
        'directing' => '/dXDiMKbX70UjX6Scd8vizJiCJzd.jpg 1909',
        'actress-in-a-supporting-role' => '/2XAq7bFsdHYjweA4mh56sXIsfF1.jpg 1909',
        'cinematography' => '/wTYloLFvIRTVcDAU8YjBdY9scV4.jpg 1906',
    ),
    'tt0080716' => array( // Fame
        'music-original-score' => '/aFfKEkLA3K3izYtheS6A42udyYa.jpg 1280',
        'music-original-song' => '/5UlUXIhfwQs8HVrTgBikVGTb9fZ.jpg 1280',
        'sound-mixing' => '/aFfKEkLA3K3izYtheS6A42udyYa.jpg 1280',
        'film-editing' => '/aFfKEkLA3K3izYtheS6A42udyYa.jpg 1280',
    ),
    'tt0081150' => array( // Melvin and Howard
        'actress-in-a-supporting-role' => '/je9gLrJsPHXK6GGFHvIWlumlczQ.jpg 1920',
        'writing-original-screenplay' => '/r45qZA2Rdh6D2yvcmx7gHBceG2N.jpg 1280',
    ),
    'tt0079579' => array( // Moscow Does Not Believe in Tears
        'international-feature-film' => '/hlw1D1jpRAmcss4kltrLm9XFcWP.jpg 1920',
    ),
    'tt0081398' => array( // Raging Bull
        'actor-in-a-leading-role' => '/zc08qJtGqVabsMtrMpjEHpjgWkE.jpg 1849',
        'film-editing' => '/auBoKQGXxOLrSJyke3MQs3JTB6B.jpg 1849',
    ),
    'tt0080009' => array( // Tess
        'cinematography' => '/5Z3t04KPbbuKw0eeaVHf5HxujJS.jpg 1600',
        'art-direction' => '/ko1ZcmWch7UzdVVHQPtdxAkVIOw.jpg 2080',
        'costume-design' => '/revJ1y8AH3MG0GJQuZCsoMMJhvK.jpg 1391',
    ),
    'tt0080684' => array( // The Empire Strikes Back
        'sound-mixing' => '/oV9BFAYnz6Z6X6htbVBMjn7iICu.jpg 2841',
        'special-achievement-award-visual-effects' => '/qHmkWYCqcLggS4EePw4dfFHyfKc.jpg 2841',
    ),
    'tt0079477' => array( // A Little Romance
        'music-original-score' => '/7usF5GHC9ddiMMOthNGoUHeVlOs.jpg 1600',
    ),
    'tt0078754' => array( // All That Jazz
        'film-editing' => '/cavOdHREPLGERPH26yC7tCxXWAz.jpg 1845',
        'art-direction' => '/qENZBzoqe7YVH2nYkluMfK0gpVT.jpg 1848',
        'costume-design' => '/5eFq8ogwEFQuzTZ8w8jZee46N8y.jpg 1845',
        'music-original-song-score-or-adaptation-score' => '/9fbkTTID1uHGfz64mvTDnFcu3xu.jpg 1845',
    ),
    'tt0078875' => array( // The Tin Drum
        'international-feature-film' => '/fxiqObYtVrMN3sObipunFQG0wDB.jpg 1802',
    ),
    'tt0077928' => array( // Midnight Express
        'writing-adapted-screenplay' => '/mvup39jkMx580XkHJktWNNMKZd2.jpg 1845',
        'music-original-score' => '/gfS5tL3AaWbYDRuemlN0o2Msj0e.jpg 1838',
        'film-editing' => '/gfS5tL3AaWbYDRuemlN0o2Msj0e.jpg 1838',
    ),
    'tt0077280' => array( // The Buddy Holly Story
        'music-original-song-score-or-adaptation-score' => '/eOq11cvuOyY1LMU4cV8g9O9lkT9.jpg 1920',
    ),
    'tt0077416' => array( // The Deer Hunter
        'best-picture' => '/zuiqmBjmrt5YZoiV6oCT0sNynle.jpg 2884',
        'directing' => '/pdtaEkkGeNqdQPMF42r0rm1MXo8.jpg 2279',
        'actor-in-a-supporting-role' => '/e3oUdOBjocgVZiEzI6djtF6rchn.jpg 1641',
        'film-editing' => '/gChSpEYDYJvklSMS5JUpgHukcM9.jpg 2295',
        'sound-mixing' => '/2uMVbtuniSxX1dasmcNhundXa3o.jpg 1600',
    ),
    'tt0076319' => array( // A Little Night Music
        'music-original-song-score-or-adaptation-score' => '/ov7ZTBymY0bujqUZJkebkK3tzXO.jpg 1920',
    ),
    'tt0076348' => array( // Madame Rosa
        'international-feature-film' => '/999uuv2PTe4bX4wcAKkZBlWWF5v.jpg 2700',
    ),
    'tt0075265' => array( // A Star Is Born
        'music-original-song' => '/rQhDmnLf7KSnOBc0J9gdJ82e9ph.jpg 1920',
    ),
    'tt0074119' => array( // All the President's Men
        'actor-in-a-supporting-role' => '/j66ru9b3r449ftoZFhVNX8KzJow.jpg 2882',
        'writing-adapted-screenplay' => '/slmOLv4pKUm3hBNd4ZM78PY1Dve.jpg 2885',
        'art-direction' => '/4oBsVKP7AH1FS0ufSt5GyVslM7k.jpg 1920',
        'sound-mixing' => '/qxMJJYelyHPagELkZYQ2LOGhwAE.jpg 1897',
    ),
    'tt0074972' => array( // Black and White in Color
        'international-feature-film' => '/4j3kp6njazdsmIlUcbqnkTOdQBA.jpg 1280',
    ),
    'tt0074605' => array( // Harlan County, U.S.A.
        'documentary-feature' => '/jxmP5dukLjI5BhBtRKncPdgeUN3.jpg 1920',
    ),
    'tt0074751' => array( // King Kong
        'special-achievement-award-visual-effects' => '/9D8t0ClMb9YlvzU7Vl5dpxKZGvj.jpg 1455',
    ),
    'tt0074812' => array( // Logan's Run
        'special-achievement-award-visual-effects' => '/qGpR2M61WkoVk9weFjjq3v8iXM2.jpg 3840',
    ),
    'tt0074958' => array( // Network
        'actor-in-a-leading-role nm0002075' => '/z7MKlwMEBQtlCd7us8rRPCw7N9W.jpg 2897',
        'actress-in-a-leading-role' => '/73YHIf4ugvjmB4CWUg926FlzoM1.jpg 1600',
        'actress-in-a-supporting-role' => '/e0pVOxiQYY1QpMBizfTF82JMGm8.jpg 1600',
        'writing-original-screenplay' => '/41FwdpNnKzLUYFyEEB4tEiBkOlI.jpg 1920',
        'cinematography' => '/kLLMeGCTfxhq7ijuWUgt6zTO9kg.jpg 1873',
    ),
    'tt0071411' => array( // Dersu Uzala
        'international-feature-film' => '/96dCoyA6lF6p9ZjsEOmHaY2vr3f.jpg 2172',
    ),
    'tt0072890' => array( // Dog Day Afternoon
        'writing-original-screenplay' => '/xdMrLGbdNUo4qYwx8q8JbbZrEK3.jpg 1920',
    ),
    'tt0073486' => array( // One Flew over the Cuckoo's Nest
        'best-picture' => '/x1HVWPILRd8Jyx9MdazT9Tcw6Q5.jpg 2879',
        'directing' => '/uCL1sbb36XYCUQ3B7yDgw2aXrwE.jpg 2850',
        'actor-in-a-leading-role' => '/8We2Ktv5EdDVef3OSsumjTQ5h8t.jpg 3690',
        'actress-in-a-leading-role' => '/1PZ9yFoeapMVYTCz1zI226IyQia.jpg 1600',
        'writing-adapted-screenplay' => '/oyJaC8mdHcusQrJJX7Tt560THeo.jpg 2842',
    ),
    'tt0118564' => array( // Affliction
        'actor-in-a-supporting-role' => '/qalhRb2fpZ5jvDxoAmJAODJcrFN.jpg 1280',
    ),
    'tt0073692' => array( // Shampoo
        'actress-in-a-supporting-role' => '/23LIzEflinyYMV4O6pPPmmzTKzD.jpg 1600',
    ),
    'tt0073113' => array( // The Hindenburg
        'special-achievement-award-sound-effects' => '/gHKrQMmSxybL7En5N9qBjr99q8v.jpg 3840',
        'special-achievement-award-visual-effects' => '/3c0Yt2KnRQQl2e6iuUDJQxdp2IE.jpg 1920',
    ),
    'tt0071115' => array( // Alice Doesn't Live Here Anymore
        'actress-in-a-leading-role' => '/holC6ldGxPcGMQSff89NQqK27Wu.jpg 2900',
    ),
    'tt0071129' => array( // Amarcord
        'international-feature-film' => '/vEBI763KiZLHSVtepD7Vu1GPIo2.jpg 3840',
        'directing' => '/vEBI763KiZLHSVtepD7Vu1GPIo2.jpg 3840',
        'writing-original-screenplay' => '/xIWtDKFaXASftXSLz09sgYCIGyO.jpg 1600',
    ),
    'tt0071598' => array( // Harry and Tonto
        'actor-in-a-leading-role' => '/o8HPjQyAynCaOj2D115TpUlylGG.jpg 1280',
    ),
    'tt0071604' => array( // Hearts and Minds
        'documentary-feature' => '/7mfa35AZFWEj25dwqTSTw68ixLK.jpg 1920',
    ),
    'tt0071877' => array( // Murder on the Orient Express
        'actress-in-a-supporting-role' => '/tp43YjqmzBu8MBOphL64v1cJQPt.jpg 2804',
        'actor-in-a-leading-role' => '/t2SncvEC8YtFqk2V6VGmz33WIZn.jpg 1920',
    ),
    'tt0071577' => array( // The Great Gatsby
        'costume-design' => '/nxPOtOQ7K2DvymWP0mwBiF9KzfT.jpg 1920',
        'music-original-song-score-or-adaptation-score' => '/o6Hfn411WdqBPAN01qBEB96eLac.jpg 1920',
    ),
    'tt0070819' => array( // A Touch of Class
        'actress-in-a-leading-role' => '/16GNOnTm9UMUndI5trHQXhBNrS9.jpg 2400',
        'writing-original-screenplay' => '/16GNOnTm9UMUndI5trHQXhBNrS9.jpg 2400',
    ),
    'tt0069467' => array( // Cries and Whispers
        'cinematography' => '/d5LpZ3H8NvoyMUNCi6Se3klSCel.jpg 3840',
        'writing-original-screenplay' => '/ukjFrKaimbcehd6XJTgREUz0n4e.jpg 1920',
    ),
    'tt0070460' => array( // Day for Night
        'international-feature-film' => '/A1VdOaIVAfnXFef0z68Yxxiebxl.jpg 1920',
    ),
    'tt0070510' => array( // Paper Moon
        'actress-in-a-supporting-role nm0001575' => '/3slpxjggEMlIyPWWnCArCfL88g3.jpg 2812',
    ),
    'tt0070047' => array( // The Exorcist
        'writing-adapted-screenplay' => '/rlmMty1fUAuQgJOzGTPT7Xd3T0m.jpg 3840',
        'sound-mixing' => '/f9d2VU5nV8v8biXxU0CbsoSG7u3.jpg 3840',
        'cinematography' => '/2ja7F11K54oI5PAwQ5ljZ7VnkL9.jpg 1920',
    ),
    'tt0070735' => array( // The Sting
        'best-picture' => '/potI2lYT0RL2d21dfRsx2YtHkEU.jpg 2898',
        'directing' => '/9Ks2LZiwdbCD6kDFHUVuJuSnYvI.jpg 2898',
        'writing-original-screenplay' => '/x2ljyfLOrjAori0Xgz5JWzaWrpt.jpg 1849',
        'film-editing' => '/9Ks2LZiwdbCD6kDFHUVuJuSnYvI.jpg 2898',
        'art-direction' => '/5QUeJQQlZTIuexCNVA5HWwJl8vU.jpg 2098',
        'costume-design' => '/meohJjdTSXsHIItQgWcpEMVA1so.jpg 2905',
        'music-original-song-score-or-adaptation-score' => '/sgYGfClaOhQff4DqQLLJ5DpAb4I.jpg 1280',
    ),
    'tt0070903' => array( // The Way We Were
        'music-original-score' => '/2RNoskVoj0QbWIHcBJ4ROJWolX3.jpg 1280',
        'music-original-song' => '/dzlVE8zuRhzqDTyPcr0OaiZdvLF.jpg 1280',
    ),
    'tt0068327' => array( // Cabaret
        'directing' => '/ArsQuh1PXKawrhEmIi45AkxSC7H.jpg 1920',
        'actress-in-a-leading-role' => '/cLyYh2jsbfsuNh178gK6yTJaq33.jpg 1920',
        'actor-in-a-supporting-role' => '/kozvobmzExiTWs1IwMfopZnkCsY.jpg 1920',
        'cinematography' => '/2gAMLe5QtKLUb98Ex3YFPiFS86h.jpg 1920',
        'film-editing' => '/qjt44B9N9qTqivAsOEH75CmOKhQ.jpg 1920',
        'art-direction' => '/yzrDYr7W0tpwuOsv50PeAg4lA28.jpg 1920',
        'music-original-song-score-or-adaptation-score' => '/cVZthPkeuuZPA4FM1es6TANtEQV.jpg 1920',
        'sound-mixing' => '/msaMOAbo4FK1qGG6mWHU82to36g.jpg 1920',
    ),
    'tt0044837' => array( // Limelight
        'music-original-score' => '/5s3wP3qs1NGea3fRQ08JGFvRxPU.jpg 1460',
    ),
    'tt0068334' => array( // The Candidate
        'writing-original-screenplay' => '/6weg6tPGmYMbwPldIJFmi2JzAck.jpg 1920',
    ),
    'tt0068361' => array( // The Discreet Charm of the Bourgeoisie
        'international-feature-film' => '/z6NI6n5MvQZMZJbXKLiyFl1yDeA.jpg 1800',
    ),
    'tt0069404' => array( // Travels with My Aunt
        'costume-design' => '/mF2nZkkzsPRgow836ukgHiG4cHL.jpg 1600',
    ),
    'tt0067093' => array( // Fiddler on the Roof
        'cinematography' => '/gsido7KdJux4nBpTaEF1zcqEqOK.jpg 1280',
        'music-original-song-score-or-adaptation-score' => '/cffjlhzvZitiPH24vLmsl420jk1.jpg 1280',
        'sound-mixing' => '/ejI35dDzKWyzyLRjBAvoprzogtW.jpg 1920',
    ),
    'tt0067309' => array( // Klute
        'actress-in-a-leading-role' => '/lnhNB5B2NB3TN095mzQ4t6uX30O.jpg 1280',
    ),
    'tt0067741' => array( // Shaft
        'music-original-song' => '/wLvv3V9ueDxqhHXCpmfa1rPDXzH.jpg 1440',
    ),
    'tt0067116' => array( // The French Connection
        'best-picture' => '/nTcJ4WhvSVYNrhk96wzxxmTGZno.jpg 2880',
        'directing' => '/z4IXD2nCyEN0PKdg0yaAbkqFaq8.jpg 2768',
        'actor-in-a-leading-role' => '/bx49gtUJm2UHwQe2sVksUZRGvXb.jpg 2768',
        'writing-adapted-screenplay' => '/sf7habpQsdMwJF76Se43fSAQ9yi.jpg 1920',
        'film-editing' => '/4FXgNHhUHcDnnfZ7nB3XZWnJFcB.jpg 1845',
        'cinematography' => '/wo6eY1TIoXSnj93p0ylryt4sIEh.jpg 2244',
    ),
    'tt0065777' => array( // The Garden of the Finzi Continis
        'international-feature-film' => '/tKkZ4p9qJJwTDlmpJGQKFVkJdOo.jpg 1280',
    ),
    'tt0067328' => array( // The Last Picture Show
        'actor-in-a-supporting-role nm0424565' => '/u2hjWXhTnKpLnVxPDJT7WDsxQmq.jpg 2048',
        'actress-in-a-supporting-role nm0001458' => '/fQcbyJAPOHuzqHJhIQ7GPFo8T70.jpg 2048',
        'actor-in-a-supporting-role nm0000313' => '/7KniZS4AmVo6GqVRwtbAZpS3tC5.jpg 1920',
    ),
    'tt0065593' => array( // Cromwell
        'costume-design' => '/742Cz4YmyJ9hy2xs4VwqrtaRdIg.jpg 1600',
    ),
    'tt0065889' => array( // Investigation of a Citizen above Suspicion
        'international-feature-film' => '/5oXJSUCxZC91Wjmt86RvtP8dNBa.jpg 1848',
    ),
    'tt0065976' => array( // Let It Be
        'music-original-song-score-or-adaptation-score' => '/cwBZadG1E9y9E15j5WjP3syv5ys.jpg 2872',
    ),
    'tt0066011' => array( // Love Story
        'music-original-score' => '/x1oEWRbJ4BtO7SJzvJB7lkGv4zR.jpg 1920',
    ),
    'tt0066026' => array( // M*A*S*H
        'writing-adapted-screenplay' => '/61Fb7j1ijldebrMMkhoZXzn04Et.jpg 1451',
        'directing' => '/61Fb7j1ijldebrMMkhoZXzn04Et.jpg 1451',
    ),
    'tt0066319' => array( // Ryan's Daughter
        'actor-in-a-supporting-role' => '/u52D8huuW6jLRX6alphIFTzUeiV.jpg 3598',
        'cinematography' => '/dYxXg0IFpGj2YKCLaUbdGUxj9YV.jpg 1920',
    ),
    'tt0066579' => array( // Women in Love
        'actress-in-a-leading-role' => '/qPdZ14hHZLV2vOyGEUKWz9j2H9T.jpg 3840',
    ),
    'tt0064030' => array( // Anne of the Thousand Days
        'costume-design' => '/lVkfwmjHoWMFLAnq197eq8EnEQj.jpg 1447',
        'actor-in-a-leading-role' => '/lVkfwmjHoWMFLAnq197eq8EnEQj.jpg 1447',
    ),
    'tt0064115' => array( // Butch Cassidy and the Sundance Kid
        'writing-original-screenplay' => '/ggh5J4urTWE4sYIU7x55HZWixpl.jpg 2158',
        'cinematography' => '/ubeJDBeaAE4nF5OkuY5BKGRESbD.jpg 1288',
        'music-original-score' => '/7LrIUxlnvKnej4FqM3gCLKDTguU.jpg 1466',
        'music-original-song' => '/b3bPXsxHk59vGBu5G1VKB0TkzDj.jpg 2158',
    ),
    'tt0064117' => array( // Cactus Flower
        'actress-in-a-supporting-role' => '/8iF08YtgmhulU2u7f7LHbFH23Q5.jpg 1280',
    ),
    'tt0064418' => array( // Hello, Dolly!
        'art-direction' => '/tM0TJ2oeyPQWuEVNkdopPAQFx6x.jpg 1920',
        'music-original-song-score-or-adaptation-score' => '/uLKGSXB8QNF3Q9uGl4GSe2RuCJS.jpg 1921',
        'sound-mixing' => '/mIUkiRico3k1brypNXLSKbJmR2h.jpg 1920',
    ),
    'tt0064840' => array( // The Prime of Miss Jean Brodie
        'actress-in-a-leading-role' => '/azByK121vDh7GUgi0tFXLEIP7dJ.jpg 1845',
    ),
    'tt0065126' => array( // True Grit
        'actor-in-a-leading-role' => '/ylwpKjPXtRHi3anBrZFiXTmnL0k.jpg 1920',
    ),
    'tt0062622' => array( // 2001: A Space Odyssey
        'visual-effects' => '/sF4sN9zw0tI7uV2ISC4CaVpNUC5.jpg 2250',
    ),
    'tt0062994' => array( // Funny Girl
        'actress-in-a-leading-role' => '/hk48cMstREeRGXpep38uiRXwkxc.jpg 1439',
        'music-original-song-score-or-adaptation-score' => '/y08xXyavnp0bJCMxragiX9fWEQV.jpg 1439',
    ),
    'tt0063385' => array( // Oliver!
        'best-picture' => '/i31k11p9m8VxZ36OXdmKUjTZO68.jpg 1432',
        'directing' => '/wGfMK29UiXNHmfPi4noNLZCw6b5.jpg 1451',
        'art-direction' => '/wQWezjsWlBPLeVbmPx1VECbxsU8.jpg 1432',
        'music-original-song-score-or-adaptation-score' => '/jbBsOAfMT0WoJimeiWFUcrWaMYB.jpg 1455',
        'sound-mixing' => '/zvY5t9foKC3mShNbQwVYpJSeHlh.jpg 1424',
        'honorary-award' => '/9rmlonermepk8S9b1hR6RAg54ko.jpg 1421',
    ),
    'tt0063227' => array( // The Lion in Winter
        'actress-in-a-leading-role' => '/6qOwPdMcn8xGX54amEakv1aTLWI.jpg 1288',
        'writing-adapted-screenplay' => '/haKSPSGwvTNC4QvlhVOo1rA9egC.jpg 1441',
        'music-original-score' => '/ji4cuLjVhMevKO1mo6KB5sbmCVM.jpg 1288',
        'actor-in-a-leading-role' => '/rEVTWKwRYPtnGURZRZngeIsVEIF.jpg 1288',
    ),
    'tt0063688' => array( // The Thomas Crown Affair
        'music-original-song' => '/5P57wW9dYYjaI1eBXSi2RmQ75zg.jpg 1920',
    ),
    'tt0061418' => array( // Bonnie and Clyde
        'actress-in-a-supporting-role' => '/cFpO4uYHghYBVjlqWJNe89n181D.jpg 1920',
        'cinematography' => '/gY98TpnWxTvlptEWJFVpOBiQrJg.jpg 1920',
    ),
    'tt0061439' => array( // Camelot
        'art-direction' => '/gxHmuzIL40V2KgidIypEeZjlTl7.jpg 1415',
        'costume-design' => '/7TDNSkZDWE1p8ndDdVvOKHBh7q7.jpg 1920',
        'music-original-song-score-or-adaptation-score' => '/4zOME0LPJv9zZSpA5dfR0dqxvcg.jpg 1280',
    ),
    'tt0060802' => array( // Closely Watched Trains
        'international-feature-film' => '/2ZRPslESATNGHihkuPzGKFwuzWF.jpg 1280',
    ),
    'tt0061512' => array( // Cool Hand Luke
        'actor-in-a-supporting-role' => '/en3foitmQOu6fX2NKOzcYBek7fQ.jpg 1418',
    ),
    'tt0061584' => array( // Doctor Dolittle
        'music-original-song' => '/mWIvHssuDRH5aZqRpqaYfGaND0R.jpg 1284',
        'visual-effects' => '/tQOmqOKjuguU6DckisHDLezxYyM.jpg 1284',
    ),
    'tt0061735' => array( // Guess Who's Coming to Dinner
        'actress-in-a-leading-role' => '/n1RM8gIt74BrecTgL4GpS9kdYJI.jpg 2842',
        'writing-original-screenplay' => '/1qfbJ7ozn4q8Xg8y15Oh5gEAryH.jpg 2842',
        'best-picture' => '/gNXIhomNUNsDoG0d0EC4bnqPU57.jpg 1292',
    ),
    'tt0061811' => array( // In the Heat of the Night
        'best-picture' => '/ejn0nV314Ukcq3pgH967gimZ3xA.jpg 1849',
        'actor-in-a-leading-role' => '/xbJAwETl8H2wBbsagmlOTI77gGI.jpg 1845',
        'writing-adapted-screenplay' => '/wCIz8jFT35ZEl9pKieHruS3X4Ph.jpg 1845',
        'film-editing' => '/m5fz7UYBSh6o7ZXs7yPpBpQdUqf.jpg 1600',
        'sound-mixing' => '/4E6G9ckv25GyY8pjmveDR9exEgg.jpg 1849',
    ),
    'tt0061578' => array( // The Dirty Dozen
        'sound-editing' => '/fxTIus7F9shXxcAybbPHTvgPPaQ.jpg 1920',
        'film-editing' => '/yKpz1rsTb4OMpfeazhYDgNA7HyP.jpg 1920',
    ),
    'tt0062362' => array( // Thoroughly Modern Millie
        'music-original-score' => '/ktXRGCmgAdyhgblss2ajYNh223M.jpg 1920',
    ),
    'tt0060438' => array( // A Funny Thing Happened on the Way to the Forum
        'music-original-song-score-or-adaptation-score' => '/kPQJykRFPQob1nhZ8SyVsoQew5Q.jpg 1280',
    ),
    'tt0061138' => array( // A Man and a Woman
        'writing-original-screenplay' => '/D1cbHmVe5M6yRRDpt9ZrZvpoTf.jpg 2880',
        'international-feature-film' => '/cB12toXbgu0acajYVU4OnF6G5S4.jpg 2880',
    ),
    'tt0060472' => array( // Grand Prix
        'film-editing' => '/oTbmkjg7Mkr5hJDRuEWmK2sdQP3.jpg 1543',
        'sound-mixing' => '/oTbmkjg7Mkr5hJDRuEWmK2sdQP3.jpg 1543',
        'sound-editing' => '/oTbmkjg7Mkr5hJDRuEWmK2sdQP3.jpg 1543',
    ),
    'tt0060424' => array( // The Fortune Cookie
        'actor-in-a-supporting-role' => '/ykMa2L0imY1RFgFp5XYmykk61zS.jpg 2287',
    ),
    'tt0059894' => array( // The War Game
        'documentary-feature' => '/zux4krYcGnesvh5IuQTC1WES5PE.jpg 1294',
    ),
    'tt0061184' => array( // Who's Afraid of Virginia Woolf?
        'actress-in-a-leading-role' => '/lfPaJPLj94Zh4ZvPcEuINI14jNQ.jpg 1920',
        'actress-in-a-supporting-role' => '/nG8EWuck39RlgZktp5WxqlinGr0.jpg 1920',
        'cinematography-black-and-white' => '/ctqkwVmqd7yoIM2IixvteDGu1X7.jpg 1920',
        'art-direction-black-and-white' => '/8SAr6xhoRgAuPnO9iYrAqIvryzk.jpg 1920',
        'costume-design-black-and-white' => '/e9li8GBmDkWEjgJtg2FOgcfTvxY.jpg 1440',
        'actor-in-a-leading-role' => '/mUi0CoUNyGqtqXuE0kLOaX8prGY.jpg 1920',
        'music-original-score' => '/j9Z4uBegR6ynne22cnAa0cox3dj.jpg 2189',
        'writing-adapted-screenplay' => '/8SAr6xhoRgAuPnO9iYrAqIvryzk.jpg 1920',
    ),
    'tt0059573' => array( // A Patch of Blue
        'actress-in-a-supporting-role' => '/pBW1s390zgP28yInqvhAR6jyDXb.jpg 1454',
    ),
    'tt0059113' => array( // Doctor Zhivago
        'writing-adapted-screenplay' => '/wiOz0ioaT5fnwCJ2kYx45QhKtg6.jpg 1920',
        'cinematography-color' => '/dP7URLQaCcyRUPIaKBAk4wLyH58.jpg 1920',
        'art-direction-color' => '/bhMmqVlhrL8O28fAnItxdD13OP5.jpg 1920',
        'costume-design-color' => '/7U5lXXpiRk4qvqQtQxzH7Jlmp6G.jpg 1920',
        'music-original-score' => '/iQAR1EDxAONWBtPxEDc4TYHuMSj.jpg 1280',
    ),
    'tt0059712' => array( // Ship of Fools
        'cinematography-black-and-white' => '/17iHhPDalyaVskgVHIF5qdqwOnr.jpg 1316',
        'art-direction-black-and-white' => '/t3bXP5pUnckfoJ8WonlvAGovCun.jpg 1280',
        'best-picture' => '/t3bXP5pUnckfoJ8WonlvAGovCun.jpg 1280',
    ),
    'tt0059243' => array( // The Great Race
        'sound-editing' => '/2yIsBvvAQsOm9f1uAR77QAxAHUt.jpg 1400',
    ),
    'tt0059674' => array( // The Sandpiper
        'music-original-song' => '/9g0G5S2wqnptUPq2vWg12L3qXg.jpg 1417',
    ),
    'tt0059800' => array( // Thunderball
        'visual-effects' => '/jKfQMC20OBkiOuyyXPWqfQBnOAk.jpg 3682',
    ),
    'tt0057877' => array( // Becket
        'writing-adapted-screenplay' => '/9168tC7WXU9goVRnpLfduqGSc36.jpg 1397',
        'actor-in-a-leading-role nm0000009' => '/9168tC7WXU9goVRnpLfduqGSc36.jpg 1397',
        'actor-in-a-leading-role nm0000564' => '/9168tC7WXU9goVRnpLfduqGSc36.jpg 1397',
    ),
    'tt0058092' => array( // Father Goose
        'writing-original-screenplay' => '/4zSp3NvGgsOSo7s18FZcwb4Juok.jpg 1300',
    ),
    'tt0058150' => array( // Goldfinger
        'sound-editing' => '/dmfJKPzfMbmlboehVFcp71KeUFV.jpg 1793',
    ),
    'tt0058331' => array( // Mary Poppins
        'actress-in-a-leading-role' => '/5wtwOavcJjY7Q2eTIUQNr0PlXUE.jpg 1793',
        'film-editing' => '/8pjBXyLQEKQrXcrcwFcJTauq31L.jpg 1280',
        'music-original-score' => '/p1KsIhMBqRZio0sXilDKaDA8MII.jpg 2656',
        'music-original-song' => '/nh85dtrePPY8YGIWh034sT3YDxm.jpg 1280',
        'visual-effects' => '/5wtwOavcJjY7Q2eTIUQNr0PlXUE.jpg 1793',
    ),
    'tt0058672' => array( // Topkapi
        'actor-in-a-supporting-role' => '/lw8GddcSsv9Yl5qc1KP5XvIIa38.jpg 1280',
    ),
    'tt0058385' => array( // My Fair Lady
        'best-picture' => '/n17DWD1Jp2GeQsuzukCYHcbzkgb.jpg 2048',
        'directing' => '/nqI06TlFxzQAHsfSLUz5VDYm1Cp.jpg 2048',
        'actor-in-a-leading-role' => '/n17DWD1Jp2GeQsuzukCYHcbzkgb.jpg 2048',
        'cinematography-color' => '/nqI06TlFxzQAHsfSLUz5VDYm1Cp.jpg 2048',
        'art-direction-color' => '/n17DWD1Jp2GeQsuzukCYHcbzkgb.jpg 2048',
        'costume-design-color' => '/n17DWD1Jp2GeQsuzukCYHcbzkgb.jpg 2048',
        'music-original-song-score-or-adaptation-score' => '/nqI06TlFxzQAHsfSLUz5VDYm1Cp.jpg 2048',
        'sound-mixing' => '/n17DWD1Jp2GeQsuzukCYHcbzkgb.jpg 2048',
    ),
    'tt0056825' => array( // America America
        'art-direction-black-and-white' => '/pmAFiu0ZZp7D6VXXdv4giw0qwHc.jpg 1280',
    ),
    'tt0056801' => array( // Federico Fellini's 8-1/2
        'costume-design-black-and-white' => '/4CwSdIRe7EvSJ8VvmlqNNV6Fd7M.jpg 3840',
        'international-feature-film' => '/jatbyORW44h3AyOB9giORHHPA6q.jpg 1844',
        'directing' => '/sjSQRWnHldkdmhPey8bb0Q6msrh.jpg 3840',
        'writing-original-screenplay' => '/4g5yE31w0WwVzi5JrnUFaHEeU6i.jpg 3840',
    ),
    'tt0056085' => array( // How the West Was Won
        'writing-original-screenplay' => '/mJt4QDEZfGNOcNVf9u16Euq7sn7.jpg 1280',
        'film-editing' => '/dYde9eU0Yi3MIEP5z0eXcYD8Iet.jpg 1918',
        'sound-mixing' => '/yrxBEOMp1rwO1QhBP31xR1sGUnp.jpg 1920',
    ),
    'tt0055895' => array( // Days of Wine and Roses
        'music-original-song' => '/vnP5nfRADCvFBAhSkxkBBbTm4Ki.jpg 3681',
    ),
    'tt0055913' => array( // Divorce--Italian Style
        'writing-original-screenplay' => '/q7rZmEDhBOlM8vXEvrqZ2SFl0Uc.jpg 1920',
    ),
    'tt0056541' => array( // Sweet Bird of Youth
        'actor-in-a-supporting-role' => '/qmnBFnuyTmj2TuSZcK5BipCm30y.jpg 1280',
    ),
    'tt0056197' => array( // The Longest Day
        'cinematography-black-and-white' => '/8OCxAZaplkU7R4xmLrq4z7NgQo0.jpg 1451',
        'visual-effects' => '/mjQzKwC5DezsySSeiLyITEuebLq.jpg 1451',
    ),
    'tt0056592' => array( // To Kill a Mockingbird
        'actor-in-a-leading-role' => '/uuaKtd6WwNCel9aBfgJoR1zLc11.jpg 1849',
        'writing-adapted-screenplay' => '/9yzIq7uNp1HuVZcYHrUbblNch2Y.jpg 1849',
        'art-direction-black-and-white' => '/sy42wWu2DpJ5YI7I5LTG4kjfLPx.jpg 1849',
    ),
    'tt0056687' => array( // What Ever Happened to Baby Jane?
        'costume-design-black-and-white' => '/4kWlUFJIVhejs55PuC1cNnP1wa.jpg 2800',
    ),
    'tt0054698' => array( // Breakfast at Tiffany's
        'music-original-score' => '/1HMoIkfVHckgXFWrabQS7uXPF3W.jpg 2500',
        'music-original-song' => '/e7s4UI1Ihhhdl4UAh7UDqEzpCPl.jpg 1921',
        'art-direction-color' => '/oMB9OEE1NSnohAVZxUp2Ff2WzKa.jpg 1920',
    ),
    'tt0055031' => array( // Judgment at Nuremberg
        'actor-in-a-leading-role nm0001703' => '/b9w0tocXII7z69YzXU3WYBJM6fQ.jpg 1983',
        'writing-adapted-screenplay' => '/6wtSB8Jz6EfhfKOe2g3SxcSDshj.jpg 1457',
        'best-picture' => '/dLkrIXyzt6VUHHXoP61v4zlFh3B.jpg 1280',
        'film-editing' => '/bDsXa3PV3biQ8ZK1tQyK4vlkvCc.jpg 1777',
    ),
    'tt0053779' => array( // La Dolce Vita
        'costume-design-black-and-white' => '/w7nKllSyMYsE0fquyXNre0kCuLl.jpg 1441',
        'directing' => '/w7nKllSyMYsE0fquyXNre0kCuLl.jpg 1441',
        'writing-original-screenplay' => '/3lRyumrACuEehZzF9KXER94OTKS.jpg 1437',
    ),
    'tt0055471' => array( // Splendor in the Grass
        'writing-original-screenplay' => '/aKlvUAEWFH9bM5eIfKQwlYj6AYZ.jpg 1920',
    ),
    'tt0054953' => array( // The Guns of Navarone
        'visual-effects' => '/jxlPvLcgKPxfO3Cg4S2pohcvNfs.jpg 1920',
    ),
    'tt0054997' => array( // The Hustler
        'cinematography-black-and-white' => '/bX1ZMiTnuygtfFLFAAzWYA2aGNm.jpg 2169',
        'art-direction-black-and-white' => '/i8qXasGQ4YtBDBsfmUQUkkELHSf.jpg 1920',
    ),
    'tt0055499' => array( // Through a Glass Darkly
        'international-feature-film' => '/sK29OJKFbyX7MQlzZIccqT2jwq2.jpg 1920',
        'writing-original-screenplay' => '/hgxiN71oVGS5QE69lZ4xdFM884f.jpg 1600',
    ),
    'tt0054749' => array( // Two Women
        'actress-in-a-leading-role' => '/tN2HnZ6xxIwzZAyOvoBWGqs7M0B.jpg 3072',
    ),
    'tt0055614' => array( // West Side Story
        'best-picture' => '/oa6aE010s3rySQ1oOZS2nEaqx7J.jpg 1557',
        'directing' => '/6v8xmQ13BleUaziRZfYi0oxheM7.jpg 3455',
        'actor-in-a-supporting-role' => '/egpTwHkwKGGmn6xmCn9rAg1LLN9.jpg 2256',
        'actress-in-a-supporting-role' => '/uNPLwaxQTsDDI5rFMpkXC7ufuuM.jpg 2116',
        'cinematography-color' => '/6v8xmQ13BleUaziRZfYi0oxheM7.jpg 3455',
        'film-editing' => '/egpTwHkwKGGmn6xmCn9rAg1LLN9.jpg 2256',
        'art-direction-color' => '/l9vlyP4FTCYISuz0hgCfXRcrmsW.jpg 3472',
        'costume-design-color' => '/jl3oEWM65TaI7zHYmJ1dwg4N66O.jpg 2273',
        'music-original-song-score-or-adaptation-score' => '/jl3oEWM65TaI7zHYmJ1dwg4N66O.jpg 2273',
        'sound-mixing' => '/l9vlyP4FTCYISuz0hgCfXRcrmsW.jpg 3472',
        'writing-adapted-screenplay' => '/oa6aE010s3rySQ1oOZS2nEaqx7J.jpg 1557',
    ),
    'tt0053622' => array( // Butterfield 8
        'actress-in-a-leading-role' => '/ykH9jmcwvKkDOxvMaP9O4vXOiQ3.jpg 1920',
    ),
    'tt0053804' => array( // Exodus
        'music-original-score' => '/2UCk5wnnI4MZwrmSFahGV08A1JM.jpg 3840',
    ),
    'tt0054198' => array( // Never on Sunday
        'music-original-song' => '/zFGQBwoCNPE0JkhBktNn6dwcXPt.jpg 1280',
    ),
    'tt0054326' => array( // Sons and Lovers
        'cinematography-black-and-white' => '/t1kgBCD1Q474vTYm4MOZSud54FB.jpg 3840',
    ),
    'tt0053604' => array( // The Apartment
        'best-picture' => '/gxNVpK5veZERXc0t8HIlHv7Iteu.jpg 2901',
        'directing' => '/coVgJ3Y4n76CwCOd6Ba3iNFe3Ym.jpg 2901',
        'writing-original-screenplay' => '/bJpKoUIjGlZKxZcZTsIcG6zZeYO.jpg 1440',
        'film-editing' => '/2L8U8rUyWeFTb6n1egTNeJsEsvj.jpg 1451',
        'art-direction-black-and-white' => '/bZO1SiSwBpOvSsI2bytPjY4M0ry.jpg 1451',
    ),
    'tt0053810' => array( // The Facts of Life
        'costume-design-black-and-white' => '/f22PRRjl8NngjIhg2W27gRfQGBk.jpg 3600',
        'writing-original-screenplay' => '/f22PRRjl8NngjIhg2W27gRfQGBk.jpg 3600',
    ),
    'tt0054387' => array( // The Time Machine
        'visual-effects' => '/pUR7izSlPVnzIXOlcsvK4cog5QI.jpg 1920',
    ),
    'tt0052896' => array( // A Hole in the Head
        'music-original-song' => '/yQcv4EUvR5WdLKCLdbEyHZCDfGO.jpg 1920',
    ),
    'tt0053146' => array( // Black Orpheus
        'international-feature-film' => '/31CRiWaYPZEcwqDCBWmjitX5dxD.jpg 1920',
    ),
    'tt0053172' => array( // Pillow Talk
        'writing-original-screenplay' => '/9l4kdaNa2xzHqFgDY3jQh2F4uXV.jpg 1432',
        'actress-in-a-supporting-role' => '/9l4kdaNa2xzHqFgDY3jQh2F4uXV.jpg 1432',
    ),
    'tt0053226' => array( // Room at the Top
        'actress-in-a-leading-role' => '/n1lJyELKUv2dDuGCQIA0W7O7Sjx.jpg 1920',
        'writing-adapted-screenplay' => '/bpKNMsicHbVkQC2TaOCm8v4mfVj.jpg 1920',
    ),
    'tt0052738' => array( // The Diary of Anne Frank
        'actress-in-a-supporting-role' => '/zvJKLhCuZiDh4WNZfCn0a64V9Gk.jpg 3840',
        'cinematography-black-and-white' => '/bNZbBHgXKlQQNH7RjvmitvdWDct.jpg 3840',
        'art-direction-black-and-white' => '/bNZbBHgXKlQQNH7RjvmitvdWDct.jpg 3840',
    ),
    'tt0050706' => array( // My Uncle
        'international-feature-film' => '/pCrev0pbt4ZqWwDDNNKZWcDNz96.jpg 1440',
    ),
    'tt0052182' => array( // Separate Tables
        'actor-in-a-leading-role' => '/w0eR1hctDfsZuXDYzI6oUBs64zB.jpg 3840',
        'actress-in-a-supporting-role' => '/nlidjTOLmSUUfgvvkUnT1WIZk8x.jpg 3840',
        'actress-in-a-leading-role' => '/w0eR1hctDfsZuXDYzI6oUBs64zB.jpg 3840',
    ),
    'tt0051525' => array( // The Defiant Ones
        'writing-original-screenplay' => '/aKh9LxuU2wCtSAfRiVgQNwevU6B.jpg 1457',
        'cinematography-black-and-white' => '/Ap8iGXjRSco10DSyhFvXDKl7FgO.jpg 1457',
        'film-editing' => '/Ap8iGXjRSco10DSyhFvXDKl7FgO.jpg 1457',
        'best-picture' => '/Ap8iGXjRSco10DSyhFvXDKl7FgO.jpg 1457',
    ),
    'tt0050306' => array( // Designing Woman
        'writing-original-screenplay' => '/cpkiGD0NcRPMBewjG4YIKZsKF3U.jpg 1497',
    ),
    'tt0050933' => array( // Sayonara
        'actor-in-a-supporting-role' => '/sb8Zal5iKyBWgUdohQYmEE4f8CA.jpg 3072',
        'actress-in-a-supporting-role' => '/sb8Zal5iKyBWgUdohQYmEE4f8CA.jpg 3072',
        'art-direction' => '/sb8Zal5iKyBWgUdohQYmEE4f8CA.jpg 3072',
        'sound-recording' => '/46l5pPCBEIYsFdZWqDGO8wLlchd.jpg 1280',
    ),
    'tt0050212' => array( // The Bridge on the River Kwai
        'best-picture' => '/2RGy8uoJIIOsMiraYa0UxgvcID0.jpg 2612',
        'directing' => '/2RGy8uoJIIOsMiraYa0UxgvcID0.jpg 2612',
        'actor-in-a-leading-role' => '/d1oSJMMygWT1redrtBANtllwNZb.jpg 1920',
        'writing-adapted-screenplay' => '/10XgaXe3okrDsLwXzIXBUbCbHjF.jpg 1920',
        'cinematography' => '/oM3lhQ2A05Dj3Lzy0OrW8mFd3vx.jpg 3840',
        'film-editing' => '/kCvG9Xtz33d7X3BQvV6MgMYIC5X.jpg 3840',
        'music-original-song-score-or-adaptation-score' => '/rMIiQtgtxeg0gWkFX27nk4v6j7Y.jpg 1920',
    ),
    'tt0050356' => array( // The Enemy Below
        'visual-effects' => '/mdAfVGjZb6effnYswkyjcljz3HA.jpg 1920',
    ),
    'tt0051077' => array( // The Three Faces of Eve
        'actress-in-a-leading-role' => '/hepvwTkwl8Ug044GbP8PsKVVjT7.jpg 2169',
    ),
    'tt0048947' => array( // Anastasia
        'actress-in-a-leading-role' => '/g6Vl06NqyxeRv6LTpczCNh6zovS.jpg 1449',
    ),
    'tt0048960' => array( // Around the World in 80 Days
        'best-picture' => '/6oqFHELOYI7qnrqWQCT8vFbRD2a.jpg 3840',
        'writing-adapted-screenplay' => '/1GncIlas0p1bpjj6Kk5j9P1f6Zl.jpg 1920',
        'cinematography-color' => '/2Vnz1YBT8k5S2feuQB8qCWI3Q10.jpg 3840',
        'film-editing' => '/pK7E4wgu71WaU9FgOn7gZVYkgZD.jpg 3840',
        'music-original-score' => '/63DFlozrxrA70HMQOKt7zoJJkzq.jpg 3840',
        'costume-design-color' => '/pK7E4wgu71WaU9FgOn7gZVYkgZD.jpg 3840',
    ),
    'tt0049261' => array( // Giant
        'directing' => '/3O6EOvE2OkpluF4pqsnhUMjcDrC.jpg 1796',
    ),
    'tt0049456' => array( // Lust for Life
        'actor-in-a-supporting-role' => '/njwJZ0BWcxMNANPZA5ukiqBgSZ5.jpg 3840',
    ),
    'tt0049778' => array( // Somebody Up There Likes Me
        'cinematography-black-and-white' => '/pRn0p6iaz4etGuN26HCmMmSLpfL.jpg 3840',
        'art-direction-black-and-white' => '/fuvcDb70lKbEv6bLmyHpn9Vf4FK.jpg 3840',
    ),
    'tt0049470' => array( // The Man Who Knew Too Much
        'music-original-song' => '/wwxiGsv9RpDnggMq138kdwB70Gl.jpg 2891',
    ),
    'tt0048980' => array( // The Red Balloon
        'writing-original-screenplay' => '/8Dm6rpVKYIZqO4VVz80pD9p78bI.jpg 1920',
    ),
    'tt0048028' => array( // East of Eden
        'actress-in-a-supporting-role' => '/dD0akZdcfMkqiBXPM05lebLwiX3.jpg 2094',
    ),
    'tt0048491' => array( // Picnic
        'film-editing' => '/pmPJRlNc6FUAznwQeEIJov2o9hc.jpg 1280',
        'art-direction-color' => '/pmPJRlNc6FUAznwQeEIJov2o9hc.jpg 1280',
    ),
    'tt0047444' => array( // Samurai, The Legend of Musashi
        'international-feature-film' => '/V1AB88hU5yNEbz5vicMtG1p9lQ.jpg 1600',
    ),
    'tt0046808' => array( // Broken Lance
        'writing-original-story' => '/t0JZuJjPV354oimk78OYQnSrbz.jpg 1337',
    ),
    'tt0047296' => array( // On the Waterfront
        'best-picture' => '/2gch7Aa2RMbvN85k3LcN68Ll0wz.jpg 1798',
        'directing' => '/sQB7HuwiQWfiEkR2UDZ1yEWbjxB.jpg 3354',
        'actor-in-a-leading-role' => '/2gch7Aa2RMbvN85k3LcN68Ll0wz.jpg 1798',
        'actress-in-a-supporting-role' => '/sQB7HuwiQWfiEkR2UDZ1yEWbjxB.jpg 3354',
        'writing-original-screenplay' => '/sAVGUNuHHK2A3bI8gTL5SS2MNaj.jpg 2304',
        'cinematography-black-and-white' => '/rFk6X73fSo87m7rE13E1cGB0WIU.jpg 2560',
        'film-editing' => '/gg499tjamzfGEH20ZyAFhvhPj72.jpg 2412',
        'art-direction-black-and-white' => '/oi65HpQzdgTkcytAyKF12CUWIZB.jpg 2878',
    ),
    'tt0047437' => array( // Sabrina
        'costume-design-black-and-white' => '/4xbcDT9uNZKYdwUACtxfCupigAR.jpg 1435',
        'writing-adapted-screenplay' => '/4xbcDT9uNZKYdwUACtxfCupigAR.jpg 1435',
    ),
    'tt0046874' => array( // The Country Girl
        'actress-in-a-leading-role' => '/kV9ioDwm2aErRXa8oh6jSBYLPCt.jpg 1440',
        'writing-adapted-screenplay' => '/cJSHB8X9wxeCWFRL1EThPCFG8xb.jpg 1440',
        'art-direction-black-and-white' => '/fC1BkV0CLURQhWVfjVpYY26sIR9.jpg 1440',
    ),
    'tt0047086' => array( // The High and the Mighty
        'music-original-score' => '/5nfDyZlvAyGxSJ1vA6FgLzRTYex.jpg 1339',
    ),
    'tt0045591' => array( // Calamity Jane
        'music-original-song' => '/ucD9Au1sRwKDm8SMj8lsQGwdQGq.jpg 1920',
    ),
    'tt0045793' => array( // From Here to Eternity
        'best-picture' => '/zNWYIhhbfgwyScdYXG84fq010KT.jpg 2080',
        'directing' => '/rpno1Wi6Jqj0qGCjf35rdxwfuY5.jpg 2080',
        'actor-in-a-supporting-role' => '/aYVH4NBuuAdLK54fe4acFtJAkcJ.jpg 2302',
        'actress-in-a-supporting-role' => '/fAqWtwJP3uZqvzGQwbMQFpHfV2d.jpg 1280',
        'writing-adapted-screenplay' => '/sXM3ZFZsgF1gswdsagJtxZi6kKd.jpg 1442',
        'cinematography-black-and-white' => '/bnHQkeCqCPX1RKBmontI9lgxb6j.jpg 2318',
        'film-editing' => '/pN3pkVGR4CSROAQORN3KLSoUW2M.jpg 2080',
        'sound-recording' => '/MovJcyFiqDF8oT4iQX7sTM8ivL.jpg 2080',
        'actress-in-a-leading-role' => '/sXM3ZFZsgF1gswdsagJtxZi6kKd.jpg 1442',
    ),
    'tt0046303' => array( // Shane
        'cinematography-color' => '/kIjsP0SEo21GtqZ11Y5jQwqG8gj.jpg 1486',
    ),
    'tt0046359' => array( // Stalag 17
        'actor-in-a-leading-role' => '/rM3C9s0b9oiOQDdrfLSOoE0sjWl.jpg 1920',
    ),
    'tt0044509' => array( // Come Back, Little Sheba
        'actress-in-a-leading-role' => '/kYdWvf7mbYVY7k2G9t4KPkJiVo8.jpg 2048',
    ),
    'tt0045039' => array( // Plymouth Adventure
        'visual-effects' => '/9ju37PNksljWrkB6P5Pn2ZqjBo1.jpg 1441',
    ),
    'tt0044672' => array( // The Greatest Show on Earth
        'best-picture' => '/y22C1YyK8YXjU8LHoyA06MclOs6.jpg 1920',
        'costume-design-color' => '/rOa5t4ZbjnRVDIyrJteZk8tksnQ.jpg 1920',
        'writing-original-story' => '/465tiYCNQG4VDS4EVS8G7Tyh1VI.jpg 1920',
    ),
    'tt0044829' => array( // The Lavender Hill Mob
        'writing-original-screenplay' => '/cTo1eqvRbCbqrUv4Fv8AJ6mm1w2.jpg 3840',
    ),
    'tt0045333' => array( // With a Song in My Heart
        'music-original-song-score-or-adaptation-score' => '/Aah5TbBbew0FHonuyqfA9vd3ke8.jpg 1600',
        'actress-in-a-supporting-role' => '/1EOTCVu8ohejJg6FdnIcgFhZcxm.jpg 1600',
    ),
    'tt0043924' => array( // A Place in the Sun
        'directing' => '/eVMOiS8LVn26RC2MdI1The6WkK4.jpg 2765',
        'writing-adapted-screenplay' => '/53B7MbVZ4QjUp8bfxQTsZrVKq1g.jpg 1440',
        'cinematography-black-and-white' => '/h1YZm4tMsklm9gDFsA6HuaR6fJt.jpg 1440',
        'film-editing' => '/yIxsybnHm4ZNE49FXkese0gOpmb.jpg 2765',
        'costume-design-black-and-white' => '/rFsvuSoTM0MKNsKfb4cO7DwP9Aw.jpg 1442',
        'music-original-score' => '/tDFf8d14SnhRo2y4UkDTi3X9lvr.jpg 1442',
    ),
    'tt0044081' => array( // A Streetcar Named Desire
        'actress-in-a-leading-role' => '/nu4NETxHnZbjDlNBhgPw3b14Mkl.jpg 1488',
        'actor-in-a-supporting-role' => '/wKoifVJTiS86EwEaiWMTCF9Pm2L.jpg 1488',
        'actress-in-a-supporting-role' => '/quRut1l18U5txLC8F3ryFUdAL79.jpg 1488',
        'art-direction-black-and-white' => '/lugsjWv0OBmMpaMJVmKYZEeNKPs.jpg 1664',
        'music-original-score' => '/4GWlkSvX8zbYlHBc149dY2KFakW.jpg 1680',
    ),
    'tt0043278' => array( // An American in Paris
        'best-picture' => '/hVvW015x8cD2X0KthGovw27EpF2.jpg 1920',
        'writing-original-screenplay' => '/wNWtNbhtc7FsqpQjedlPqOoF9hH.jpg 2220',
        'cinematography-color' => '/isGRRGOVDSNt0wMjmmv6d7CGNxX.jpg 1479',
        'art-direction-color' => '/ePKMqwE21ES44wIcaeazj7Z0WwO.jpg 1920',
        'costume-design-color' => '/naPWsBHv5Moq9GEMAVm1wzcWkIf.jpg 1616',
        'music-original-song-score-or-adaptation-score' => '/23D41xHy0d38nMg6z2QQmf9qBBr.jpg 2400',
    ),
    'tt0042650' => array( // Kon-Tiki
        'documentary-feature' => '/bb6MPh5S1TbRIkWLJugCMTSILrI.jpg 3840',
    ),
    'tt0042876' => array( // Rashomon
        'international-feature-film' => '/icLbRzGmeLcBMekVWcakf5IQk22.jpg 1920',
    ),
    'tt0042200' => array( // Annie Get Your Gun
        'music-original-song-score-or-adaptation-score' => '/4iv5sk7YSiWWEWpKM5msygbkxG1.jpg 1480',
        'art-direction-color' => '/4iv5sk7YSiWWEWpKM5msygbkxG1.jpg 1480',
    ),
    'tt0042276' => array( // Born Yesterday
        'actress-in-a-leading-role' => '/g8LEIDC4fa7lFvU8iRXp23Uuog0.jpg 1480',
    ),
    'tt0042546' => array( // Harvey
        'actress-in-a-supporting-role' => '/Aw4suTVpU2Gv7czzkDYtf0a7tcr.jpg 1600',
    ),
    'tt0041838' => array( // Samson and Delilah
        'art-direction-color' => '/rPngu4diZQSMMb8TqvtQ3sZUkS5.jpg 1920',
        'costume-design-color' => '/rPngu4diZQSMMb8TqvtQ3sZUkS5.jpg 1920',
    ),
    'tt0040137' => array( // The Walls of Malapaga
        'international-feature-film' => '/fpIOKknFLR0qhdJltoC0bOpwuSc.jpg 1920',
    ),
    'tt0041587' => array( // A Letter to Three Wives
        'directing' => '/x10yK0lDxShalhMQ6Hdc4qaPjl5.jpg 1440',
        'writing-adapted-screenplay' => '/le9N9l9WfncZ16TN4sshWPIbBPb.jpg 1440',
    ),
    'tt0041113' => array( // All the King's Men
        'best-picture' => '/tYEPyM1Ln62jz2QNAVD5FPiumoV.jpg 3840',
        'actor-in-a-leading-role' => '/tYEPyM1Ln62jz2QNAVD5FPiumoV.jpg 3840',
        'actress-in-a-supporting-role' => '/tYEPyM1Ln62jz2QNAVD5FPiumoV.jpg 3840',
        'film-editing' => '/tYEPyM1Ln62jz2QNAVD5FPiumoV.jpg 3840',
    ),
    'tt0041594' => array( // Little Women
        'art-direction-color' => '/wOZnq087HitFKPjsRTprJvaOX5u.jpg 3464',
        'cinematography-color' => '/pqcwhSw086UK9xkYpGxceFZHwiQ.jpg 3464',
    ),
    'tt0041716' => array( // On the Town
        'music-original-song-score-or-adaptation-score' => '/sLCIhLNzA03yX1vyHByTwcm4ftS.jpg 1920',
    ),
    'tt0040076' => array( // The Adventures of Don Juan
        'costume-design-color' => '/k3utgcLuVvg4lYeSBHN5Vpumkxo.jpg 1480',
    ),
    'tt0040522' => array( // The Bicycle Thief
        'special-foreign-language-film-award' => '/toJaSQenav7BPj45IQQZny13b7k.jpg 1457',
    ),
    'tt0041452' => array( // The Heiress
        'actress-in-a-leading-role' => '/vPS1JRO4zqc20Td79myLhG0g2OT.jpg 1480',
        'art-direction-black-and-white' => '/gRFJEKhKhojfnzgq7SPkNFHvVuc.jpg 1480',
        'costume-design-black-and-white' => '/teLPc9WBsA0k3nsLBvQNwM0XUbM.jpg 1484',
        'music-original-score' => '/d4xjxjs7nIsiMxWpI0pIQ8hOWi.jpg 1480',
    ),
    'tt0040308' => array( // Easter Parade
        'music-original-song-score-or-adaptation-score' => '/xNC8KOhDhvdWbt6CpIr43xm3aw8.jpg 1472',
    ),
    'tt0040416' => array( // Hamlet
        'best-picture' => '/zd82wMeXBrvQDxbKAAHP1Bjmexk.jpg 1920',
        'actor-in-a-leading-role' => '/zd82wMeXBrvQDxbKAAHP1Bjmexk.jpg 1920',
        'art-direction-black-and-white' => '/zd82wMeXBrvQDxbKAAHP1Bjmexk.jpg 1920',
        'costume-design-black-and-white' => '/zd82wMeXBrvQDxbKAAHP1Bjmexk.jpg 1920',
    ),
    'tt0040491' => array( // Joan of Arc
        'cinematography-color' => '/8XnOMLb9U7c7A42f24D0m5F4NXU.jpg 1280',
        'costume-design-color' => '/8XnOMLb9U7c7A42f24D0m5F4NXU.jpg 1280',
    ),
    'tt0040495' => array( // Johnny Belinda
        'actress-in-a-leading-role' => '/aY0qDwHtVE6pthjNHadWKtXshTQ.jpg 1475',
        'actress-in-a-supporting-role' => '/lvnjK7DeuIMwoarmadc4cAMpuvC.jpg 1476',
    ),
    'tt0040506' => array( // Key Largo
        'actress-in-a-supporting-role' => '/UO0syAR6uVec7Niu97DYZN7noP.jpg 1920',
    ),
    'tt0040705' => array( // Portrait of Jennie
        'visual-effects' => '/1yPFTB3pktkb4TtxABYCIUvNyQC.jpg 1280',
    ),
    'tt0040636' => array( // The Naked City
        'cinematography-black-and-white' => '/5JwGMismYqZdPmhf4zoNmeVvKkp.jpg 1280',
        'film-editing' => '/j8jfHP5ImgfZG1bHdA5yK3zb9Bs.jpg 1280',
    ),
    'tt0040806' => array( // The Snake Pit
        'sound-recording' => '/7v2Fs7CjOfKYOHCBZzZ7fRVXuK8.jpg 3840',
    ),
    'tt0039267' => array( // Climbing the Matterhorn
        'short-subject-two-reel' => '/gAapzZzTQoyQj58vb8KbqViYRjH.jpg 1280',
    ),
    'tt0039628' => array( // Miracle on 34th Street
        'actor-in-a-supporting-role' => '/aqog3wp9U5sipxYvFqm0rZ1c3ux.jpg 1480',
        'writing-original-story' => '/lS5OZ5YWvliWt15lXOoLNRcyKKc.jpg 1470',
        'writing-adapted-screenplay' => '/i2ePuKypCE9rzh5pLCsimGa4DG6.jpg 1480',
    ),
    'tt0039634' => array( // Mother Wore Tights
        'music-original-song-score-or-adaptation-score' => '/nPsDtRIJ1aqMLkBZWzdxOwNfqBZ.jpg 2207',
    ),
    'tt0039190' => array( // The Bishop's Wife
        'sound-recording' => '/suQZvINa5hn1JdQHYUJTUZCPaFc.jpg 3074',
    ),
    'tt0038589' => array( // The Harvey Girls
        'music-original-song' => '/hW0B120x9fUKtHhD8TiPW0Kqiko.jpg 1920',
    ),
    'tt0037514' => array( // Anchors Aweigh
        'music-original-song-score-or-adaptation-score' => '/xDyyookdyk3Lw8DnEwj5z1sj7ih.jpg 1460',
        'cinematography-color' => '/bnqKZvuueyLgCRDhkd4SrxxvnOH.jpg 2215',
    ),
    'tt0037547' => array( // Blood on the Sun
        'art-direction-black-and-white' => '/4Rn1u4wIkw5bA34zV5niXelovAO.jpg 2048',
    ),
    'tt0037913' => array( // Mildred Pierce
        'actress-in-a-leading-role' => '/mIjdZULsGznIyvVhzYlIPu2pfji.jpg 1480',
    ),
    'tt0037120' => array( // National Velvet
        'actress-in-a-supporting-role' => '/bQvnoLJlfYbNTqSjZFBLAGFlnI5.jpg 1280',
        'film-editing' => '/2Qo4hlvLJtpqUYvgIUkWs2eNyAK.jpg 1280',
        'directing' => '/2Qo4hlvLJtpqUYvgIUkWs2eNyAK.jpg 1280',
    ),
    'tt0038109' => array( // Spellbound
        'music-original-score' => '/3frowlm1TgU6qWKVd6g6b8lYQYx.jpg 1436',
        'directing' => '/oDuTEWa2xpwjCBnUaz0xRGti1T3.jpg 1434',
        'visual-effects' => '/45HFziT30x25QxQdWPkhSIqFbKR.jpg 1467',
    ),
    'tt0038116' => array( // State Fair
        'music-original-song' => '/cC4CG8HGwiAW36AEpTGji7p8QTs.jpg 1480',
    ),
    'tt0037536' => array( // The Bells of St. Mary's
        'sound-recording' => '/ko6kYSIrLTZhWivXPRdLgfyIQMc.jpg 1478',
    ),
    'tt0037884' => array( // The Lost Weekend
        'best-picture' => '/vyINER8nv4kAJyCIq2Sr1xjOOjC.jpg 1483',
        'cinematography-black-and-white' => '/z8DWjVAUblLozTWfuS9SrIZfNJ2.jpg 1428',
        'directing' => '/arKqfZ3YGrehcrquEPZsqpwmjF.jpg 1437',
        'actor-in-a-leading-role' => '/a3eYLIK5eYSHAJTtOy9PdciVjxx.jpg 1435',
        'writing-adapted-screenplay' => '/kkiYCU5U6xiNhHPvRapLPyXJGHX.jpg 1435',
    ),
    'tt0038260' => array( // Wonder Man
        'visual-effects' => '/A7SWTqarBhOte0afa9KtpY6mDOx.jpg 1280',
    ),
    'tt0037280' => array( // Since You Went Away
        'music-original-score' => '/iNtDMweCwbigoaU7hc74bnQDsKG.jpg 1437',
        'visual-effects' => '/5T7bn8pJq9fv9cMWJsOgsWqej7j.jpg 1920',
    ),
    'tt0035616' => array( // Air Force
        'film-editing' => '/3xBgxbXKywR3N8KRURHnYENx5io.jpg 1440',
        'visual-effects' => '/3xBgxbXKywR3N8KRURHnYENx5io.jpg 1440',
    ),
    'tt0035896' => array( // For Whom the Bell Tolls
        'actress-in-a-supporting-role' => '/pvn9N2S4b4AomcstFJxKHWZ6nWS.jpg 2048',
    ),
    'tt0036172' => array( // The More the Merrier
        'actor-in-a-supporting-role' => '/4IMXrFujngObRrdmSy1BERVFWXN.jpg 1280',
    ),
    'tt0036377' => array( // The Song of Bernadette
        'actress-in-a-leading-role' => '/aiNrgPoo7CdwjWIjLkgD2SqOovi.jpg 1280',
        'cinematography-black-and-white' => '/9BgTOx4HcPp7HE1CGTZEWC7q0HJ.jpg 1280',
        'art-direction-black-and-white' => '/gt8ggG8JP8aWRLBS2hNqL7SlXy1.jpg 1280',
        'music-original-score' => '/73l0zFIArRZu5OEcOZfxq477y81.jpg 1280',
    ),
    'tt0036547' => array( // Yankee Doodle Mouse
        'short-film-animated' => '/fJ2Vt9qDMfBvXzhadY5TjZ22PXE.jpg 1280',
    ),
    'tt0034862' => array( // Holiday Inn
        'music-original-song' => '/9QdIt97ihkHsAHajP5c4TL99Yua.jpg 1821',
        'music-original-song-score-or-adaptation-score' => '/icdc3Ca85QCaA5Y0QXcrdEvKxjx.jpg 1460',
    ),
    'tt0033774' => array( // Johnny Eager
        'actor-in-a-supporting-role' => '/xNXG5rnhf7NevzNMB2lRDQAvgXT.jpg 1300',
    ),
    'tt0035093' => array( // Mrs. Miniver
        'best-picture' => '/jhgdeX0jUX03ptvuW7OMHkfzRwo.jpg 2080',
        'directing' => '/jhgdeX0jUX03ptvuW7OMHkfzRwo.jpg 2080',
        'actress-in-a-leading-role' => '/usT4BBkAxnJzwgwKIQel9ek2p9u.jpg 2080',
        'actress-in-a-supporting-role nm0942863' => '/usT4BBkAxnJzwgwKIQel9ek2p9u.jpg 2080',
        'writing-adapted-screenplay' => '/jhgdeX0jUX03ptvuW7OMHkfzRwo.jpg 2080',
        'cinematography-black-and-white' => '/usT4BBkAxnJzwgwKIQel9ek2p9u.jpg 2080',
    ),
    'tt0035140' => array( // Now, Voyager
        'music-original-score' => '/pHnAbIwHoRXFvib0KU4hZxQcXPA.jpg 1457',
    ),
    'tt0034522' => array( // The Black Swan
        'cinematography-color' => '/o8hrgb4N1PgQ0Dp6itagMLGvnaG.jpg 1920',
    ),
    'tt0035431' => array( // This above All
        'art-direction-black-and-white' => '/9AdMMPPCse9UwJaxcOaRn2knPOx.jpg 1920',
    ),
    'tt0035567' => array( // Woman of the Year
        'writing-original-screenplay' => '/ddEvDEXNfcD5GlVZo0tYzLaZN8g.jpg 1480',
    ),
    'tt0033532' => array( // All That Money Can Buy
        'music-original-score' => '/wgGY5OzTuFBM1CULaBYNLLJ0K95.jpg 1280',
    ),
    'tt0033405' => array( // Blood and Sand
        'cinematography-color' => '/j1XBNKATXB9uI83mM6ysWD7SCjg.jpg 1920',
    ),
    'tt0033407' => array( // Blossoms in the Dust
        'art-direction-color' => '/Ab7XDbL8ogjFHhIAhC4xeOnblDM.jpg 1280',
    ),
    'tt0033467' => array( // Citizen Kane
        'writing-original-screenplay' => '/vVMh8NK0IqxiRdiEztHfClyRnNw.jpg 1465',
        'art-direction-black-and-white' => '/2yG6mDer3RHmtTL3tsMcwPciATP.jpg 2603',
        'sound-recording' => '/xZHEjsCfa2bebr2tAQ5LbDPX5jR.jpg 1280',
    ),
    'tt0033729' => array( // How Green Was My Valley
        'best-picture' => '/ucQESsrG63LsA5HD70aaPxEyORk.jpg 1463',
        'directing' => '/gqLAgdAEU8D5rhUiSz9Mfahw687.jpg 1913',
        'actor-in-a-supporting-role' => '/wMfJz5Vi1s2Pq3BNhoCPotAPBdQ.jpg 1915',
    ),
    'tt0033741' => array( // I Wanted Wings
        'visual-effects' => '/caikBGqclAYkA9NUWgZSsELgai4.jpg 1920',
    ),
    'tt0033824' => array( // Lend a Paw
        'short-film-animated' => '/lPN0B81dr2lTVb7kYAD79iFHQsc.jpg 1920',
    ),
    'tt0034167' => array( // Sergeant York
        'actor-in-a-leading-role' => '/yL17vziaEGdJJC9Lgi9LpXzd7wu.jpg 1476',
        'film-editing' => '/lXJjCeJbSlM54F5TXXTJ4InoTIJ.jpg 1280',
    ),
    'tt0034248' => array( // Suspicion
        'actress-in-a-leading-role' => '/sBasGinQVyKATPFy1kD6iItD5Xm.jpg 1472',
    ),
    'tt0032976' => array( // Rebecca
        'best-picture' => '/46p36NyMO6f25YtSqSYiwz4mKbW.jpg 1417',
        'directing' => '/1nh3efDQJqoiSwd00uMYKb7eEHg.jpg 1280',
        'visual-effects' => '/oHh0HOpNx7kQ0avK0VvfYM5gDvf.jpg 1414',
        'cinematography-black-and-white' => '/uVp8c5JvaCPlfKgz8AKitCG99c2.jpg 1413',
    ),
    'tt0032904' => array( // The Philadelphia Story
        'actor-in-a-leading-role' => '/nZVnbRosurRi9fGRglBGtcsTQbD.jpg 1600',
        'writing-adapted-screenplay' => '/76Hg8VC3QT8D7CrdNucpJmTzueQ.jpg 1472',
    ),
    'tt0031679' => array( // Mr. Smith Goes to Washington
        'writing-original-story' => '/lyQuSM6ekK9HSye3b2P53Veal3N.jpg 1438',
        'film-editing' => '/rJyYn8d9yGieKQBdIDws3wXMkUJ.jpg 1920',
        'actor-in-a-supporting-role nm0001647' => '/lyQuSM6ekK9HSye3b2P53Veal3N.jpg 1438',
    ),
    'tt0031971' => array( // Stagecoach
        'actor-in-a-supporting-role' => '/sLdsAu7rA4F8BMIF81Ja6hLicYs.jpg 1480',
        'music-original-song-score-or-adaptation-score' => '/8B6hTTecDojgcsGWenlkTBBXhtv.jpg 1480',
        'film-editing' => '/4Tsq4F3qeDdjyvBJLAs9uLSbFmg.jpg 2176',
    ),
    'tt0032124' => array( // When Tomorrow Comes
        'sound-recording' => '/8WD5GdCNZRs5LfhPpM9S1BvzlYN.jpg 1485',
    ),
    'tt0032145' => array( // Wuthering Heights
        'cinematography-black-and-white' => '/9Zl0PD7GlGm5Kq0NBGEZtVthUhN.jpg 1426',
    ),
    'tt0030287' => array( // Jezebel
        'actress-in-a-leading-role' => '/2iFxoHJH426fD2F2GV4SoQIrVkM.jpg 2080',
        'actress-in-a-supporting-role' => '/bVUu2Bso969hi3qzJszX8VkPxzb.jpg 2080',
    ),
    'tt0029843' => array( // The Adventures of Robin Hood
        'film-editing' => '/gF5PedNJc27V8fQeoZCn1FEogK1.jpg 1472',
        'art-direction' => '/dt9lRybdiTyupd9wQLeiAybF33O.jpg 1472',
        'music-original-score' => '/plQSzJSOz2sCIsTr5U1rrKYDZrs.jpg 1471',
    ),
    'tt0029606' => array( // A Star Is Born
        'writing-original-story' => '/luK4dWPjFIJDMv2LAGpshjNK08.jpg 1440',
        'special-award' => '/luK4dWPjFIJDMv2LAGpshjNK08.jpg 1440',
    ),
    'tt0029162' => array( // Lost Horizon
        'film-editing' => '/xhrDQYZ8xPTWLBr7ku4xZvM5Znh.jpg 1466',
        'art-direction' => '/6org96NAXFMpzVE1KWofBEDiVAs.jpg 1470',
    ),
    'tt0028597' => array( // The Awful Truth
        'directing' => '/1GmMxmrciVhnIp4z1V53BfCcqnI.jpg 1280',
        'film-editing' => '/h0gCQjib0cUTr9IbjKOsNAB2hsV.jpg 1440',
        'actress-in-a-leading-role' => '/7vEt4yNJzhmCJhH22t1RgKrHz7m.jpg 3740',
    ),
    'tt0028944' => array( // The Good Earth
        'actress-in-a-leading-role' => '/z0eQq4vlTvglJmaKy3MiLPcoScO.jpg 3840',
        'cinematography' => '/rEPiWznMg8h7J67FdI1gbwGkbqn.jpg 3840',
    ),
    'tt0027996' => array( // Mr. Deeds Goes to Town
        'directing' => '/dwDjkneM6gpe5nKeprP7ZPOEHOD.jpg 3072',
    ),
    'tt0028216' => array( // San Francisco
        'sound-recording' => '/tfxbeKUz99NpIGbknfwVnnMEc2I.jpg 1280',
    ),
    'tt0028333' => array( // Swing Time
        'music-original-song' => '/7QvPkiI8Z1umfo7shUtq2yQSomu.jpg 1280',
    ),
    'tt0027468' => array( // The Country Cousin
        'short-film-animated' => '/wbUcXRdjGMs9MJ18LTBCx5qryJd.jpg 1280',
    ),
    'tt0026714' => array( // A Midsummer Night's Dream
        'cinematography' => '/tumMxmsFYdtYKQN9hqKUbzA43ko.jpg 1480',
        'film-editing' => '/tumMxmsFYdtYKQN9hqKUbzA43ko.jpg 1480',
    ),
    'tt0026421' => array( // Gold Diggers of 1935
        'music-original-song' => '/20NZq1hpDG9RYlyMlPQwRzuIuGf.jpg 1280',
    ),
    'tt0026752' => array( // Mutiny on the Bounty
        'best-picture' => '/cJyvRX50WnqKdKxJ3Hk21I8BEv9.jpg 1680',
    ),
    'tt0026264' => array( // The Dark Angel
        'art-direction' => '/kY7hIRr6wa6s9kCaTYGH4ABYtDA.jpg 1660',
    ),
    'tt0024991' => array( // Cleopatra
        'cinematography' => '/zcoQynYBZzJ1xBFiZVhimMt7lqt.jpg 1464',
    ),
    'tt0025316' => array( // It Happened One Night
        'best-picture' => '/92zIaTz95H3iEZSvDMZxfTNqrpJ.jpg 1457',
        'directing' => '/ak5g3VP4eWG9LQfnYjc6HZptfnD.jpg 1400',
        'actor-in-a-leading-role' => '/pGX8vzQolXiYAnMxf3fFC1WITzQ.jpg 2080',
        'actress-in-a-leading-role' => '/rZmvbArsfKZ5tqDG8im9vIS2geo.jpg 1457',
        'writing-adapted-screenplay' => '/nEX44jWqhTqPepyQGvGVhHZPIpj.jpg 1457',
    ),
    'tt0025493' => array( // The Merry Widow
        'art-direction' => '/hVmY5IXeQYoYOBMrAwHHHYww2Kk.jpg 1440',
    ),
    'tt0023305' => array( // One Way Passage
        'writing-original-story' => '/pyGQclfMN3PYyElmP7cLVDPsLhX.jpg 3840',
    ),
    'tt0024660' => array( // The Three Little Pigs
        'short-film-animated' => '/unu1ZSeuQUimH7pMxCfh8FO3Xgs.jpg 1920',
    ),
    'tt0021635' => array( // Bad Girl
        'directing' => '/hBIfRuPdN4zjblBixj7kLNo0RRz.jpg 1296',
        'writing-adapted-screenplay' => '/whq53Ir6f62UE9stHleYI6Fe30L.jpg 1296',
    ),
    'tt0023458' => array( // Shanghai Express
        'cinematography' => '/93yGbbYVGkmDV2LltYybszXxpx5.jpg 1440',
    ),
    'tt0021885' => array( // A Free Soul
        'actor-in-a-leading-role' => '/bmLKYi1mJrCmOxLva5Ia3KOhJaN.jpg 1440',
        'directing' => '/bmLKYi1mJrCmOxLva5Ia3KOhJaN.jpg 1440',
    ),
    'tt0022458' => array( // Tabu
        'cinematography' => '/tsuQtjMgEe7Ijjn8dizcGnawSS4.jpg 3740',
    ),
    'tt0020629' => array( // All Quiet on the Western Front
        'best-picture' => '/lZIJc6UWyCyw7mebZMEzqznQnxU.jpg 1477',
        'directing' => '/lZIJc6UWyCyw7mebZMEzqznQnxU.jpg 1477',
    ),
    'tt0020686' => array( // The Big House
        'writing-adapted-screenplay' => '/nOq6fOA4CuaR9oIj4VWUM9rgO4V.jpg 1280',
        'sound-recording' => '/yDmPSt52c96XL1P8uOyxGwuanze.jpg 1280',
    ),
    'tt0020827' => array( // The Divorcee
        'actress-in-a-leading-role' => '/ndQECuUDcWL91TELBNkT4iRWxS6.jpg 1463',
    ),
    'tt0019729' => array( // The Broadway Melody
        'best-picture' => '/ooS6SuUiTHAIFtmRs9HsVIeM9dv.jpg 1465',
    ),
    'tt0018379' => array( // 7th Heaven
        'directing-dramatic-picture' => '/k8hsyteBZVlxTvjO2HFULbVjDiR.jpg 1308',
        'actress-in-a-leading-role' => '/ghhUJX27PPhGsSOADzzZ0SDkLEL.jpg 1308',
        'writing-adapted-screenplay' => '/8xbOFezFcDbSnUWFJ9XpU9V32Wx.jpg 1308',
    ),
    'tt0018455' => array( // Sunrise
        'unique-and-artistic-picture' => '/52SBbA3tBTBvMyu8r9E7CaoAk6B.jpg 1280',
        'cinematography' => '/pKGFgAHVb5Ixhjhyh41YCZmQUlf.jpg 1920',
    ),
    'tt0018526' => array( // Underworld
        'writing-original-story' => '/qNiDPTRBh5L9JaIvmCyoBa6DBxg.jpg 1280',
    ),
    'tt0018578' => array( // Wings
        'best-picture' => '/kMHWmMRiDFC2AAa2t5BSgm0aslZ.jpg 1440',
        'visual-effects' => '/oZaq51zgXozLSnV4IHlUNoHhg0W.jpg 1920',
    ),
    'tt0046247' => array( // The Robe
        'actor-in-a-leading-role' => '/qGe0r7gvv3w8Qfg8unOjrC9VzDw.jpg 1280',
        'art-direction-color' => '/4zPc48g9Wx7EpEK8iehOjTMV8v1.jpg 1280',
        'costume-design-color' => '/hANcw4H629zlcsEUmefTFy0Gam.jpg 1920',
    ),
    'tt0085461' => array( // The Dresser
        'actor-in-a-leading-role nm0001215' => '/mAvNGab9Ih8geiFmZblEqEFvkpq.jpg 1280',
    ),
    'tt1302006' => array( // The Irishman
        'actor-in-a-supporting-role nm0000199' => '/n4Ev7VDNAYdPflB1ovXfbP5UQZG.jpg 1600',
    ),
    'tt0099422' => array( // Dick Tracy
        'actor-in-a-supporting-role' => '/7WDGmvWsEghTs95riwufExFDW3c.jpg 2048',
        'music-original-song' => '/c5y0T9X6Q5OM7Q2bjzPVdjVjoSV.jpg 1920',
        'art-direction' => '/uRkB8OJbbGdaNp8YyN5jvy2ykYU.jpg 2048',
    ),
    'tt0052218' => array( // Some Came Running
        'actor-in-a-supporting-role' => '/cLp8kA9o2YRoBQAeM364eLqBKH8.jpg 1454',
    ),
    'tt2582782' => array( // Hell or High Water
        'actor-in-a-supporting-role' => '/md012EHkQCXvclM9a93oN8INdDW.jpg 1413',
    ),
    'tt0036775' => array( // Double Indemnity
        'actress-in-a-leading-role' => '/5JCWx9STaywZjSg62A8IknhCls1.jpg 3840',
        'cinematography-black-and-white' => '/meuoms22GRqKXtPYsMuPYGjG6M9.jpg 1412',
        'sound-recording' => '/siu3qO7EFBkM508HwGxnHseE8FI.jpg 1920',
    ),
    'tt0033373' => array( // Ball of Fire
        'actress-in-a-leading-role' => '/paYKLNUXcKy7Ikm180SZ3fSpWaW.jpg 1280',
    ),
    'tt0035015' => array( // The Magnificent Ambersons
        'actress-in-a-supporting-role' => '/juF0kB8dOtbolzDwsbZ8w32wVYA.jpg 3840',
        'art-direction-black-and-white' => '/pkD7zVlHpBoORTtupteZxiOxaG4.jpg 2400',
    ),
    'tt0057263' => array( // Love with the Proper Stranger
        'art-direction-black-and-white' => '/cfbfV1AB5eLbUNB8Nwjxi5PwVWk.jpg 1920',
    ),
    'tt0037885' => array( // Love Letters
        'art-direction-black-and-white' => '/3TOCkMVu2FUtHnQPs739qErIZBs.jpg 1920',
    ),
    'tt0037008' => array( // Laura
        'art-direction-black-and-white' => '/d5HjGve67GkNC9lWpzZVKSotLlT.jpg 1420',
    ),
    'tt0035417' => array( // The Talk of the Town
        'art-direction-black-and-white' => '/iNdAzzbeMFxRnvrU4Y1dzuAasrh.jpg 1503',
    ),
    'tt0054885' => array( // Flower Drum Song
        'art-direction-color' => '/3x8JFMv2SNgnlFKs9HalQOoEaDn.jpg 1451',
    ),
    'tt0036984' => array( // Kismet
        'art-direction-color' => '/tK7bLbY69VMLXeOef0Xjv3sL4Ea.jpg 1280',
    ),
    'tt0086837' => array( // 2010
        'art-direction' => '/3FHrpGomAE6ld7pYuOgQf0a2yfu.jpg 1300',
        'costume-design' => '/8zvo2J1rKbzcfxaX9lHRgHgOEf0.jpg 1920',
        'sound-mixing' => '/9yYJxCh3DuReC2qLtniPdbB1m7e.jpg 1920',
    ),
    'tt0083658' => array( // Blade Runner
        'art-direction' => '/d2I7J1B3igscpMEI1XCqewwgvv4.jpg 2830',
    ),
    'tt1568911' => array( // War Horse
        'best-picture' => '/3hYYkqaq9MGYfL9Ia7uZV5t17RU.jpg 3840',
    ),
    'tt0408306' => array( // Munich
        'best-picture' => '/smfm5fUKsboqYaoTvvbSWVYXMOo.jpg 1444',
    ),
    'tt0046816' => array( // The Caine Mutiny
        'best-picture' => '/2wNFPyCXbKwWXd7C7HuXOATwocu.jpg 1280',
    ),
    'tt7740496' => array( // Nightmare Alley
        'best-picture' => '/hmsWDrB63yWLCFDsvND8XNapnOa.jpg 3840',
    ),
    'tt0046963' => array( // Executive Suite
        'cinematography-black-and-white' => '/2OkvgUg63t748ddasYsLCkJXWAS.jpg 1888',
    ),
    'tt0043014' => array( // Sunset Blvd.
        'cinematography-black-and-white' => '/tkyl4jznLHbjhL1uHjg6GPOgQnf.jpg 1469',
        'art-direction-black-and-white' => '/nF4GBmdea4naZz0t0bk7dzCpL5V.jpg 2080',
        'music-original-score' => '/pmyecYhtX0r3OmpZQOpot6c7oDH.jpg 1280',
    ),
    'tt0054743' => array( // The Children's Hour
        'cinematography-black-and-white' => '/92JG4yWFVJCwSZziIQs27D2JYC9.jpg 1456',
    ),
    'tt0048977' => array( // The Bad Seed
        'cinematography-black-and-white' => '/tqiAcUqaXPyL2oo18CIPWUGxkJk.jpg 1920',
    ),
    'tt0032484' => array( // Foreign Correspondent
        'cinematography-black-and-white' => '/zVoxZ0eonrtLOwR4fmEsEr9kRPW.jpg 1467',
    ),
    'tt0047472' => array( // Seven Brides for Seven Brothers
        'cinematography-color' => '/bUSshZTOV985QPu73wjh1iVhV46.jpg 1920',
        'writing-adapted-screenplay' => '/hRLw3zSMlUT6ivXKWGlau5yYEWD.jpg 1920',
    ),
    'tt0037059' => array( // Meet Me in St. Louis
        'cinematography-color' => '/kUnbgVgcWOZVSf7QeiT8oJgFqlA.jpg 2080',
    ),
    'tt0036723' => array( // Cover Girl
        'cinematography-color' => '/pNrkWhOhhz4pTRZJX2ldul71efp.jpg 1430',
    ),
    'tt0211915' => array( // Amélie
        'cinematography' => '/8IlDfOpJcOmv6CCoivH9vGKlMhM.jpg 1280',
    ),
    'tt0087781' => array( // The Natural
        'cinematography' => '/1Nhi3p3BWQ2oegVWdnH3hSQ0KpR.jpg 1920',
        'music-original-score' => '/9qmgQMq0xq7sjIwDCF8YccNb0Jr.jpg 1920',
        'actress-in-a-supporting-role' => '/dT78PXLrCAdvIfjsMIx89n2TtCv.jpg 1920',
    ),
    'tt0084805' => array( // Tootsie
        'cinematography' => '/vhE4Y8wDFcTHHsOXnHPr86GcHXf.jpg 2560',
        'actress-in-a-supporting-role' => '/6BmzHkX8lg07o2qsdtVliCIg1CZ.jpg 1955',
    ),
    'tt0080678' => array( // The Elephant Man
        'costume-design' => '/u7qnh8azDKP21UP9WXS1BaYWJN5.jpg 2264',
    ),
    'tt0077405' => array( // Days of Heaven
        'costume-design' => '/8mzGTj1VQHTkdzyVtHrUgfkNUIg.jpg 2800',
        'cinematography' => '/4AqksjtXvqggTrLg8JHNDzC2PZu.jpg 2844',
    ),
    'tt0107822' => array( // The Piano
        'costume-design' => '/mPnKzAZUEXxAJcOji5gCu4TYwER.jpg 1280',
        'actress-in-a-supporting-role' => '/4LujohZ7MRGdTOn8eEdA1BOYTT6.jpg 1468',
        'writing-original-screenplay' => '/qgmTfilOzv81ttYauYDTauTkuwC.jpg 3840',
    ),
    'tt6412452' => array( // The Ballad of Buster Scruggs
        'costume-design' => '/jU4JFnBGfuqGZNnu87vlNNLRDuF.jpg 1844',
    ),
    'tt1403865' => array( // True Grit
        'costume-design' => '/xXtmvkFkfoNVNqpBvTLRHVocB5a.jpg 1448',
    ),
    'tt0054215' => array( // Psycho
        'directing' => '/3vr9geltq03ojrlljNeRuAnsRFy.jpg 1920',
    ),
    'tt0047396' => array( // Rear Window
        'directing' => '/8aEe01VfGtYG2dFy9V5MqyyNPlh.jpg 1920',
        'sound-recording' => '/7r5UgEWXBX0KLoKOQrPmG7f3Kfj.jpg 3590',
    ),
    'tt0039111' => array( // The Yearling
        'directing' => '/pQdkxP14iOiykRLpv1jMbNX2rPR.jpg 1433',
        'art-direction-color' => '/unJR7ONgYrx0iMY9rrgeuV4ttFb.jpg 3840',
        'cinematography-color' => '/2NP17bHkst2OtVVrnrTixIErI0M.jpg 1424',
    ),
    'tt0053946' => array( // Inherit the Wind
        'film-editing' => '/ba1xJYXPARSrRImIJaiclLfdOsE.jpg 1920',
    ),
    'tt0107207' => array( // In the Name of the Father
        'film-editing' => '/yECkUPc4OUH2s55Eg8Q3qSGXort.jpg 1824',
    ),
    'tt0095647' => array( // Mississippi Burning
        'film-editing' => '/5OUeKlAZqiyZaFNojFMWutzwrJA.jpg 2896',
        'sound-mixing' => '/nxUwKKVYXHW5zMGfDEgmqEJ4I55.jpg 1920',
        'cinematography' => '/oZRJBeDJKdDBH2iWbY3MyWr6Tb5.jpg 1838',
    ),
    'tt3704428' => array( // Elvis
        'makeup-and-hairstyling' => '/27Kz1F9tYwZFqOC0DgFr9Wmtyza.jpg 2495',
    ),
    'tt5040012' => array( // Nosferatu
        'makeup-and-hairstyling' => '/2gAStVyyv9C3BSEKhP0a1aM3Qy9.jpg 3840',
    ),
    'tt0910970' => array( // WALL-E
        'music-original-score' => '/cxs2AYDojzmtWBgnwS0uZsixnhU.jpg 3840',
        'sound-editing' => '/eete5ZAaagldSXxDetN62V3WXcg.jpg 1920',
        'writing-original-screenplay' => '/x7O7oJO7BeXWvqXpLa5YoJd8ZD5.jpg 1920',
        'animated-feature-film' => '/APl38zZtVNAnIgI2ALsWVoRcWA.jpg 1920',
    ),
    'tt0111161' => array( // The Shawshank Redemption
        'music-original-score' => '/aFvKE82nwXUPUdBiqlY0nKMl8Te.jpg 2748',
    ),
    'tt0059017' => array( // “The Ballad Of Cat Ballou”
        'music-original-song' => '/i9hnfCTmmoR5148J4NKSmbMA2zB.jpg 1920',
        'actor-in-a-leading-role' => '/q9ZdhZloE8PUZFqwomSKEOtMi11.jpg 1920',
    ),
    'tt0102057' => array( // “When You're Alone”
        'music-original-song' => '/iA64x5H7aYo26vMkYGAswc2ujub.jpg 1280',
    ),
    'tt0145487' => array( // Spider-Man
        'sound-mixing' => '/zFfxpFELVcAaG0NdmCsGz1M6GME.jpg 1280',
    ),
    'tt0104257' => array( // A Few Good Men
        'sound-mixing' => '/xnRIy79OE3q7sAAWZXJWhRTakEl.jpg 1920',
    ),
    'tt0120863' => array( // The Thin Red Line
        'sound-mixing' => '/isRIJm3Whr2i9HqMiMqxKQiKlB8.jpg 1920',
    ),
    'tt0100802' => array( // Total Recall
        'sound-mixing' => '/wi3J8HbQorVgTV7UWSxM59LQHoM.jpg 1920',
        'special-achievement-award-visual-effects' => '/wi3J8HbQorVgTV7UWSxM59LQHoM.jpg 1920',
    ),
    'tt0046534' => array( // The War of the Worlds
        'sound-recording' => '/c5HEayoe3CI9CIDk7nexiiEHxSz.jpg 1282',
        'visual-effects' => '/hOOEpAI75roHqOWJ0PHll356Prp.jpg 1282',
    ),
    'tt0038650' => array( // It's a Wonderful Life
        'sound-recording' => '/cj5Tu7glwJ8OcYoLXKg5VB48rDB.jpg 1448',
    ),
    'tt0072684' => array( // Barry Lyndon
        'writing-adapted-screenplay' => '/pzExfTuRY1WU28AabLXboCdopA2.jpg 1794',
        'art-direction' => '/l1Lo8VWk2B5CL5TJv5L9t6x2UwD.jpg 1366',
        'costume-design' => '/QJ519Z7oS654QdbJKSQ9RXChi8.jpg 1920',
        'music-original-song-score-or-adaptation-score' => '/iGSfGcc97Zvgn8hjqX9SOSNOZrc.jpg 1728',
        'cinematography' => '/hp7DLCm30HxpYtC9LKHnZ52iQZm.jpg 2880',
    ),
    'tt0066921' => array( // A Clockwork Orange
        'writing-adapted-screenplay' => '/9L1iTXyptMR0OSRwJpGc3Ey8yb2.jpg 3840',
    ),
    'tt0057012' => array( // Dr. Strangelove or: How I Learned to Stop Worrying and Love the Bomb
        'writing-adapted-screenplay' => '/4LmNLvXP5SZ5TrZEkNhC7dbjUNV.jpg 2300',
    ),
    'tt0151568' => array( // Topsy-Turvy
        'writing-original-screenplay' => '/9KV5GNwnAhbTzCYbxzD4vIbLGrG.jpg 1920',
        'makeup-and-hairstyling' => '/33pglUNwAcaGxehyKhjAZjZ3xZQ.jpg 1920',
    ),
    'tt0117589' => array( // Secrets & Lies
        'writing-original-screenplay' => '/7jQK8MjrabTRapLcjoPFyUnig4q.jpg 1280',
    ),
    'tt0489327' => array( // Venus
        'actor-in-a-leading-role' => '/6V6ERx19MvfWZnqVqPcq1wMsTkX.jpg 1280',
    ),
    'tt0084370' => array( // My Favorite Year
        'actor-in-a-leading-role' => '/vR55W3ERSt1s0dRBqfCtUu8s0l4.jpg 1920',
    ),
    'tt0081568' => array( // The Stunt Man
        'actor-in-a-leading-role' => '/kT0cqJ4XAhXRJKqx4ljVBg5LUl9.jpg 2897',
    ),
    'tt0069198' => array( // The Ruling Class
        'actor-in-a-leading-role' => '/yjUQyxyWi8b39BCEp9ZoWekc2VV.jpg 1600',
    ),
    'tt0064382' => array( // Goodbye, Mr. Chips
        'actor-in-a-leading-role' => '/cesU896NLRUAvaUpCQ7NOHk7hw2.jpg 1525',
    ),
    'tt0075995' => array( // Equus
        'actor-in-a-leading-role' => '/2Oyu9SU0V4qBxHAlzKjFqjt9OxV.jpg 2759',
    ),
    'tt0059749' => array( // The Spy Who Came In from the Cold
        'actor-in-a-leading-role' => '/oPAfNQgg8ktxem4Tio14mVvzeEn.jpg 1920',
    ),
    'tt0088322' => array( // Under the Volcano
        'actor-in-a-leading-role' => '/pTbbsnyzCfCUPYU8gshsdRDz6VD.jpg 1920',
        'music-original-score' => '/pTbbsnyzCfCUPYU8gshsdRDz6VD.jpg 1920',
    ),
    'tt5535276' => array( // Maestro
        'actor-in-a-leading-role' => '/kLHxPCPjd3mzACKl144U7LtSFlS.jpg 1841',
        'best-picture' => '/jSJFaSa9dWMIeg5gicALOje3Vyd.jpg 1442',
    ),
    'tt0054866' => array( // Fanny
        'actor-in-a-leading-role' => '/lR6w55w1XYU9udAPWmCv6EA9Nib.jpg 1920',
    ),
    'tt0036855' => array( // Gaslight
        'actor-in-a-leading-role' => '/k8sH3RyFg1G4fHN0k9QNoHk8i4E.jpg 1920',
    ),
    'tt0104348' => array( // Glengarry Glen Ross
        'actor-in-a-supporting-role' => '/mpcXiHswPM6dYepEslmHHOUdi9Z.jpg 3840',
    ),
    'tt0050839' => array( // Peyton Place
        'actor-in-a-supporting-role nm0447913' => '/rjji4uYr1Uu6VAsZasIrRVQqzUC.jpg 1432',
    ),
    'tt0038787' => array( // Notorious
        'actor-in-a-supporting-role' => '/j0CYqT5tOeBsLQ3ZKPoN5WuAvmh.jpg 1471',
    ),
    'tt0037094' => array( // Mr. Skeffington
        'actor-in-a-supporting-role' => '/txgDCgbjgu0VcqOej4J7Hu40des.jpg 3840',
    ),
    'tt0208874' => array( // The Contender
        'actor-in-a-supporting-role' => '/gFCLOLMOb257Vtnu49s2YREt79K.jpg 1920',
    ),
    'tt0072288' => array( // Thunderbolt and Lightfoot
        'actor-in-a-supporting-role' => '/2pyV3rLGGI1hQynatvJ7vdJ4c4C.jpg 1429',
    ),
    'tt1100089' => array( // Foxcatcher
        'actor-in-a-supporting-role' => '/kISuyCYlxckEwQrF5GLyBoscyaz.jpg 1280',
    ),
    'tt0028355' => array( // Theodora Goes Wild
        'actress-in-a-leading-role' => '/86YEzaoSS7k4ETYa9dsyFURYfYp.jpg 1280',
    ),
    'tt0465551' => array( // Notes on a Scandal
        'actress-in-a-leading-role' => '/2DoD2mq5YfyC0eVZA8ZLMhMheb4.jpg 1920',
    ),
    'tt0119280' => array( // Mrs. Brown
        'actress-in-a-leading-role' => '/mYbnSiUr5HAkLTG1R7EAKFrkEVu.jpg 1920',
    ),
    'tt0340012' => array( // Being Julia
        'actress-in-a-leading-role' => '/7bg0K6PjKfPm1qlYVlhLGUnYdvU.jpg 1920',
    ),
    'tt0040823' => array( // Sorry, Wrong Number
        'actress-in-a-leading-role' => '/oAmsisAGhumwP2wwgnx711PCnnL.jpg 1440',
    ),
    'tt0029608' => array( // Stella Dallas
        'actress-in-a-leading-role' => '/mPqpkS301MnylSkImVvwyyuHwWl.jpg 1280',
    ),
    'tt0055798' => array( // Birdman of Alcatraz
        'actress-in-a-supporting-role' => '/dl91ZIPLeDJSsYyEpWAXp1nRQJe.jpg 2048',
    ),
    'tt0046187' => array( // Pickup on South Street
        'actress-in-a-supporting-role' => '/yUzi2f3XIZ3ACDanlN7kFMVQbxF.jpg 1438',
    ),
    'tt0043792' => array( // The Mating Season
        'actress-in-a-supporting-role' => '/lsUznKdNY0HahX6zCJoWnmxhLWc.jpg 1413',
    ),
    'tt0418773' => array( // Junebug
        'actress-in-a-supporting-role' => '/bgglizDnM6MFm0F216VI7l0SoyJ.jpg 1280',
    ),
    'tt0087932' => array( // The Pope of Greenwich Village
        'actress-in-a-supporting-role' => '/xsTOlHPAl1hhIvqy0qAfu8XxuHN.jpg 3840',
    ),
    'tt0069080' => array( // Pete 'n' Tillie
        'actress-in-a-supporting-role' => '/2dJyusaMWzFoEodHgGThQpypoxp.jpg 1600',
    ),
    'tt0061209' => array( // You're a Big Boy Now
        'actress-in-a-supporting-role' => '/6XMkADQ0Yau0rSIEyXJsGcb4w2a.jpg 2918',
    ),
    'tt0045883' => array( // Hondo
        'actress-in-a-supporting-role' => '/nkxvBhQih8VmAula858MsHf2B2B.jpg 1920',
    ),
    'tt6772802' => array( // Hillbilly Elegy
        'actress-in-a-supporting-role' => '/cl2boDsS0ixjSa7RCxKC3h37ADN.jpg 1280',
    ),
    'tt0085244' => array( // The Big Chill
        'actress-in-a-supporting-role' => '/oRdHwb0rohMgj7K2anvqr0y2U7r.jpg 1849',
    ),
    'tt29623480' => array( // The Wild Robot
        'animated-feature-film' => '/kH45I8RnDb1Dad3IZGfISdQGj5A.jpg 1422',
    ),
    'tt0481499' => array( // The Croods
        'animated-feature-film' => '/AeV68SYq0lUqFWP5CXy9zaKnvAZ.jpg 2947',
    ),
    'tt0892769' => array( // How to Train Your Dragon
        'animated-feature-film' => '/m7r1aqoLym8dGpcluAe6LM2ut19.jpg 3840',
    ),
    'tt0275847' => array( // Lilo & Stitch
        'animated-feature-film' => '/9k912IuCRn7kA0O63tcyWoUBxqu.jpg 1283',
    ),
    'tt2386490' => array( // How to Train Your Dragon: The Hidden World
        'animated-feature-film' => '/zlCHpLz6xYeV7O6vfBXORDEw4c7.jpg 1920',
    ),
    'tt1646971' => array( // How to Train Your Dragon 2
        'animated-feature-film' => '/4H64zfjlGv5sYRGU1qXOR9VIQVL.jpg 1449',
    ),
    'tt3521164' => array( // Moana
        'animated-feature-film' => '/pjCnkU6LxBkpHqgCxKVZKzoRF7S.jpg 3840',
    ),
    'tt0780521' => array( // The Princess and the Frog
        'animated-feature-film' => '/z62CBlBBBOoNUuuxZ1jMAcq5ARE.jpg 3840',
    ),
    'tt0133240' => array( // Treasure Planet
        'animated-feature-film' => '/f2opsSUSiMdEp6AiY2sbC8QPd8S.jpg 1920',
    ),
    'tt5198068' => array( // Wolfwalkers
        'animated-feature-film' => '/4R6hqhanDnWhtyzB2xK6vfFurqA.jpg 1848',
    ),
    'tt1865505' => array( // Song of the Sea
        'animated-feature-film' => '/iEGriDNkFlIAphz7NuIdKd158wN.jpg 1849',
    ),
    'tt0485601' => array( // The Secret of Kells
        'animated-feature-film' => '/swfx4aH3AuONCcRKk6kJh2J7Sa3.jpg 1920',
    ),
    'tt6348138' => array( // Missing Link
        'animated-feature-film' => '/5361m5JYMnkWSBgIDQSVpkeU1Wx.jpg 3555',
    ),
    'tt0787474' => array( // The Boxtrolls
        'animated-feature-film' => '/jPyxTmdg2voer0IPPzw8jceAL7E.jpg 3840',
    ),
    'tt0048347' => array( // The Man with the Golden Arm
        'art-direction-black-and-white' => '/ql7f4Ag8FY8KbdsKoeLj2yIRPRb.jpg 1472',
    ),
    'tt0035888' => array( // Flight for Freedom
        'art-direction-black-and-white' => '/6eyQvfZ8iYF1yU2CUanLEI8YAVd.jpg 1458',
    ),
    'tt0046204' => array( // The President's Lady
        'art-direction-black-and-white' => '/qBYlmqhF13wQo0I84Xe5qxN6hC5.jpg 1325',
    ),
    'tt0036581' => array( // Address Unknown
        'art-direction-black-and-white' => '/t8WaZweSXFn5VdvNHhfZ8dIa2gy.jpg 1920',
    ),
    'tt0033802' => array( // Ladies in Retirement
        'art-direction-black-and-white' => '/uM9v11rpxiXBOzPDV2PqD2Khd4c.jpg 2336',
    ),
    'tt0032221' => array( // Arizona
        'art-direction-black-and-white' => '/2iDQyDVkl2g3LW98YRMQqMlJCRf.jpg 3012',
    ),
    'tt0053957' => array( // It Started in Naples
        'art-direction-color' => '/7vo5GCWKNHJE81qkFtGeAo7yUdX.jpg 1920',
    ),
    'tt0047400' => array( // Red Garters
        'art-direction-color' => '/dSsMzNxklFqSEwx60Q8458UeYgH.jpg 1920',
    ),
    'tt0044685' => array( // Hans Christian Andersen
        'art-direction-color' => '/AwraDWwKg76E6gwcNHv72bxLjuO.jpg 1280',
        'music-original-song-score-or-adaptation-score' => '/AwraDWwKg76E6gwcNHv72bxLjuO.jpg 1280',
    ),
    'tt0037193' => array( // The Princess and the Pirate
        'art-direction-color' => '/rL1YODgGQi4YPVcVqZZo7GsZmFA.jpg 1806',
    ),
    'tt2771200' => array( // Beauty and the Beast
        'art-direction' => '/fw5TQKKNvfsoSi1L4ixRbzXJmRf.jpg 3840',
    ),
    'tt0414387' => array( // Pride & Prejudice
        'art-direction' => '/exndXifsdDluPRoqRWe8o60LbjK.jpg 1280',
    ),
    'tt0094715' => array( // Beaches
        'art-direction' => '/3c5gie2xtfOs5ZD33otDLpXnpxG.jpg 3687',
    ),
    'tt0076843' => array( // The Turning Point
        'art-direction' => '/rlXOCkER3ajPMt9IqjyebWztZUx.jpg 3189',
    ),
    'tt0115685' => array( // The Birdcage
        'art-direction' => '/utaCIG2tc6jfy7QMKk2pLoYxUos.jpg 1920',
    ),
    'tt0113670' => array( // A Little Princess
        'art-direction' => '/tcMVpjdEpsXrbPtVrSmh4uDBSiy.jpg 1280',
    ),
    'tt0105629' => array( // Toys
        'art-direction' => '/pnQuAXll7AlqmeoGp4ITLR9xARG.jpg 1920',
    ),
    'tt0079945' => array( // Star Trek - The Motion Picture
        'art-direction' => '/dldHBnmIvt1V6W20tsylpOqT46m.jpg 1423',
    ),
    'tt0056847' => array( // The Balcony
        'cinematography-black-and-white' => '/1gCB7ALrnaV61XgNQpsi77T7GaR.jpg 1890',
    ),
    'tt0035884' => array( // Five Graves to Cairo
        'cinematography-black-and-white' => '/9XyKUdia7NjE6h5CfRd5MNGMG8M.jpg 1403',
    ),
    'tt0036323' => array( // Sahara
        'cinematography-black-and-white' => '/3YudiAtwp6NdKgsSe3EuYQwpt1O.jpg 1522',
    ),
    'tt0044903' => array( // Million Dollar Mermaid
        'cinematography-color' => '/7t10ejVNUwa2dTn31X4jEbQm6KL.jpg 2513',
    ),
    'tt0045551' => array( // Beneath the 12-Mile Reef
        'cinematography-color' => '/wjSDvb1KVlc9sFcwrperrQifjnJ.jpg 2048',
    ),
    'tt0035979' => array( // Heaven Can Wait
        'cinematography-color' => '/o2M6NdrS8oNYXCua1sQOFHaXZtL.jpg 2160',
    ),
    'tt0035447' => array( // To the Shores of Tripoli
        'cinematography-color' => '/eIq657GueQHOhxzQfW7RK6X2Sgh.jpg 1920',
    ),
    'tt0040876' => array( // The Three Musketeers
        'cinematography-color' => '/p6YulEfM1pmEci80uuW7WjVSCnp.jpg 1472',
    ),
    'tt10095582' => array( // The Tragedy of Macbeth
        'cinematography' => '/h4YCk6W36ygUTYQ9dXNHxS9gflM.jpg 1478',
    ),
    'tt0417741' => array( // Harry Potter and the Half-Blood Prince
        'cinematography' => '/ntydXOj9X71Gw41soVlJv9Y4PTg.jpg 1920',
    ),
    'tt0344510' => array( // A Very Long Engagement
        'cinematography' => '/2DTEVxyeR70hskIm94fQ413hUox.jpg 1920',
    ),
    'tt5311542' => array( // Never Look Away
        'cinematography' => '/xqmsbQWj3F6CDTpnW6tQcp8v2Wo.jpg 1920',
    ),
    'tt0187393' => array( // The Patriot
        'cinematography' => '/iFOaTAFz4kdHAEZCWrqGXltGzbJ.jpg 2240',
        'sound-mixing' => '/enMdKgSOJyAsumBuXTQiZHd5CNV.jpg 2240',
    ),
    'tt0116329' => array( // Fly Away Home
        'cinematography' => '/2h8CUxfu0p8Q6j4wIQlNtapywNv.jpg 1280',
    ),
    'tt0111756' => array( // Wyatt Earp
        'cinematography' => '/ml0m4nFgbr49r3MyYKa7vhzTw03.jpg 1422',
    ),
    'tt0089643' => array( // Murphy's Romance
        'cinematography' => '/66z2nfpzKTokJ5i8mW5hpJa12Yd.jpg 1920',
    ),
    'tt0086567' => array( // WarGames
        'cinematography' => '/sMVMmDK5YvTQq8sIG5xHGLl657E.jpg 1920',
        'sound-mixing' => '/sMVMmDK5YvTQq8sIG5xHGLl657E.jpg 1920',
    ),
    'tt0078723' => array( // 1941
        'cinematography' => '/5VRYjrYIr2fEjvkoivGmfxEjZ0.jpg 1447',
    ),
    'tt0076327' => array( // Looking for Mr. Goodbar
        'cinematography' => '/572qXOLUcxcxPy4fFl4Ccjvuc4u.jpg 3691',
    ),
    'tt0096193' => array( // Sunset
        'costume-design' => '/8qa2qMHTh9sD5YpE1WJ7nWErXMW.jpg 1422',
    ),
    'tt0810784' => array( // Bright Star
        'costume-design' => '/ppW764lDiAuD4ujAEV099q9hShO.jpg 2048',
    ),
    'tt0117364' => array( // The Portrait of a Lady
        'costume-design' => '/3HD9x4s67CSfZoGSflfKzm0y7bv.jpg 1449',
    ),
    'tt10640346' => array( // Babylon
        'costume-design' => '/jsztNOiAkJtzXx0vyDGrkkIn7m5.jpg 1280',
    ),
    'tt0037017' => array( // Lifeboat
        'directing' => '/4EF6sRhAHKoeytmFPL3c7AAtYmI.jpg 1514',
    ),
    'tt0108122' => array( // Short Cuts
        'directing' => '/yCuKsBYbYwApwRNIERUw0iGhBa9.jpg 1451',
    ),
    'tt0105151' => array( // The Player
        'directing' => '/yoOWrB99PleaVqhE0MCxiXmLKeA.jpg 1849',
    ),
    'tt0064940' => array( // Fellini Satyricon
        'directing' => '/kPdvXDdXIbuKKAt9gEy13FNYgbm.jpg 1920',
    ),
    'tt8430054' => array( // Flee
        'documentary-feature' => '/CKGSEnFTpcxPJM5TzTFUJz53s.jpg 3840',
    ),
    'tt3521134' => array( // The Look of Silence
        'documentary-feature' => '/eozLsgdW5VyUEdPDuDaBD4VB86o.jpg 1920',
    ),
    'tt2375605' => array( // The Act of Killing
        'documentary-feature' => '/xHGlH9MesgbAf9oN3XyZebyO5TX.jpg 1920',
    ),
    'tt0037861' => array( // The Last Bomb
        'documentary-feature' => '/7TS4NnQ3i598sPCfuiVmEEBtgrO.jpg 1280',
    ),
    'tt0037215' => array( // Resisting Enemy Interrogation
        'documentary-feature' => '/siQslsw2EXh5EYfkPFudvnRzr4o.jpg 1280',
    ),
    'tt3674140' => array( // The Salt of the Earth
        'documentary-feature' => '/tzfH75CUiAkpsB5XtbzfDC2svmy.jpg 1920',
    ),
    'tt0186508' => array( // Buena Vista Social Club
        'documentary-feature' => '/4BQkDmQYMxMeePH6cFLbuUSTweF.jpg 1280',
    ),
    'tt0053137' => array( // On the Beach
        'film-editing' => '/wfu4KFtqwMfqKVvn6SvPNU8QzPi.jpg 1300',
    ),
    'tt0042046' => array( // The Window
        'film-editing' => '/7cVQJWjlyUw7Gl2h2walQGytmXg.jpg 1480',
    ),
    'tt0101605' => array( // The Commitments
        'film-editing' => '/hTmpsPe1BrcynFJblsOW8ovODJN.jpg 1829',
    ),
    'tt0054172' => array( // Pepe
        'film-editing' => '/kBDQja5cwHYVba8MfJOAtdwNo7e.jpg 1280',
    ),
    'tt0051496' => array( // Cowboy
        'film-editing' => '/bi1vHDEQMR4LXtVFg2dUFaxwgNr.jpg 1920',
    ),
    'tt0043459' => array( // Decision before Dawn
        'film-editing' => '/6aY7VugVhhIyUQI5iB7YmUqQ69H.jpg 1920',
    ),
    'tt0071771' => array( // The Longest Yard
        'film-editing' => '/5rsfr0AXSaC6K0N94GIgUHyFCK0.jpg 2908',
    ),
    'tt0059183' => array( // The Flight of the Phoenix
        'film-editing' => '/uGiqwnJJWYsdaQdqwDNldacWn7q.jpg 1281',
    ),
    'tt1445520' => array( // Footnote
        'international-feature-film' => '/dCeiwkaOmUlxN45tfXKDBFzLq88.jpg 1914',
    ),
    'tt0758732' => array( // Beaufort
        'international-feature-film' => '/3ufE7IgjgPdva4n1OzTXEN4ttRk.jpg 2080',
    ),
    'tt0087699' => array( // Beyond the Walls
        'international-feature-film' => '/8LQmiyU23xIbbAM4rM5jnMoFzfL.jpg 1280',
    ),
    'tt9660502' => array( // Close
        'international-feature-film' => '/u0qmQeKoAbvlAeMv81nWjMYRaRC.jpg 1920',
    ),
    'tt2024519' => array( // The Broken Circle Breakdown
        'international-feature-film' => '/qOBWhxazlJcPzCX0b0d9c91T2KU.jpg 1504',
    ),
    'tt1821593' => array( // Bullhead
        'international-feature-film' => '/3TIZQRY3mF5LdzSlCuG3muW3g7q.jpg 2953',
    ),
    'tt0109771' => array( // Farinelli: Il Castrato
        'international-feature-film' => '/fmom8kVxHlXRLUDp0KmSXnZWYCw.jpg 1280',
    ),
    'tt0095606' => array( // The Music Teacher
        'international-feature-film' => '/uh1FO1FvPDr9j1Crq449usu76ty.jpg 1280',
    ),
    'tt0089748' => array( // When Father Was Away on Business
        'international-feature-film' => '/gTN4Yo4o5r686Xbt4pQsgEmGIn7.jpg 1280',
    ),
    'tt0064091' => array( // The Battle of Neretva
        'international-feature-film' => '/vqZaRKveSjdsscUP5MLJk57OZ8P.jpg 1337',
    ),
    'tt0062277' => array( // I Even Met Happy Gypsies
        'international-feature-film' => '/bip5wIE7btHmdi6Ecx23Jw74GiN.jpg 2428',
    ),
    'tt0059829' => array( // Three
        'international-feature-film' => '/2eSy3pZSyXJhNVNpH5Hd72t8MXb.jpg 1420',
    ),
    'tt0052250' => array( // The Road a Year Long
        'international-feature-film' => '/66DPb7RAPcuArepj5azdZ2ZL15F.jpg 1280',
    ),
    'tt1379182' => array( // Dogtooth
        'international-feature-film' => '/vtWwAGtrmX4RmoQzlc1nFONQLvQ.jpg 3840',
    ),
    'tt0076208' => array( // Iphigenia
        'international-feature-film' => '/ydspGJN1tWU0dDd9L6JwybGYCPk.jpg 1920',
    ),
    'tt0057229' => array( // The Red Lanterns
        'international-feature-film' => '/xrA1eAAVcXLo8mAhHOkiRiZJz3f.jpg 1280',
    ),
    'tt9586294' => array( // Better Days
        'international-feature-film' => '/putsivYODgbKrhvwl9n4OqhPOkO.jpg 1539',
    ),
    'tt0106332' => array( // Farewell My Concubine
        'international-feature-film' => '/u7PHMbMaXPUkMXeeodf8KxR0xAT.jpg 2413',
    ),
    'tt0101640' => array( // Raise the Red Lantern
        'international-feature-film' => '/q8879SLleRXjatkqfwRAu8OIDsL.jpg 1831',
    ),
    'tt1023490' => array( // Il Divo
        'makeup-and-hairstyling' => '/eyYleKQ84UWPjbXWz3CMJQZuJML.jpg 1600',
    ),
    'tt4777008' => array( // Maleficent: Mistress of Evil
        'makeup-and-hairstyling' => '/sPUN2MKRxetA6ddNej7mUiBaqWC.jpg 3840',
    ),
    'tt1023114' => array( // The Way Back
        'makeup-and-hairstyling' => '/daCeotmmUeNn7BuX8HV0X3y3A8l.jpg 1439',
    ),
    'tt0209958' => array( // The Cell
        'makeup-and-hairstyling' => '/wSRhzwFw1sg23T4s6TFJqILgBcb.jpg 1426',
    ),
    'tt0097142' => array( // Dad
        'makeup-and-hairstyling' => '/g91XIVcgMdrB2o9oaGKGvpa00BU.jpg 1920',
    ),
    'tt0082288' => array( // Dragonslayer
        'music-original-score' => '/6udbHruzblA1QLVPXdqiOLfYp36.jpg 1920',
    ),
    'tt0072705' => array( // Bite the Bullet
        'music-original-score' => '/cm9NzIIOLvW98oE1nTQcnjfXFtj.jpg 1451',
    ),
    'tt0072149' => array( // Shanks
        'music-original-score' => '/kC6dPJZHltUZPmBuZMM2Sq630Zq.jpg 1777',
    ),
    'tt0058886' => array( // The Agony and the Ecstasy
        'music-original-score' => '/33Aeb2U7cFBcD2OS1WFv46heJG0.jpg 1280',
    ),
    'tt0049653' => array( // The Rainmaker
        'music-original-score' => '/wj80GGvP3HurGq6Uc66ONdC0TKa.jpg 1845',
    ),
    'tt0452624' => array( // The Good German
        'music-original-score' => '/ws2bX6kE8fY4iDPIQE3eWTTk7Oj.jpg 2500',
    ),
    'tt0110367' => array( // Little Women
        'music-original-score' => '/9tRbl7wHf3qkFVjWxTAqKBRNb2q.jpg 3320',
    ),
    'tt0368447' => array( // The Village
        'music-original-score' => '/hEPQeBgKaigMj6z4gg31IK0OvI7.jpg 1920',
    ),
    'tt0198781' => array( // Monsters, Inc.
        'music-original-score' => '/7F4eHQUGRUvtPp0kNOIfn5VuBJi.jpg 3680',
    ),
    'tt0120789' => array( // Pleasantville
        'music-original-score' => '/oSZWLVbJD6My3maVHNfFF3Kx5VM.jpg 2902',
    ),
    'tt0082970' => array( // Ragtime
        'music-original-score' => '/pQwUZhKnNiDRl1w9laK0veWe6n2.jpg 2080',
    ),
    'tt0037671' => array( // The Enchanted Cottage
        'music-original-score' => '/gNAartqmw5uoa6Pu5ujlcSrtpFO.jpg 1482',
    ),
    'tt0034881' => array( // I Married a Witch
        'music-original-score' => '/bztHcCnRdms1hVZbJSuOgHOpO5M.jpg 1440',
    ),
    'tt0029284' => array( // My Favorite Wife
        'music-original-score' => '/yyJnEMtaygCqublJ6nUfNmdBoma.jpg 1440',
    ),
    'tt0033396' => array( // Birth of the Blues
        'music-original-song-score-or-adaptation-score' => '/8lQtoe02bAi2GFOiVYRIGJn9168.jpg 1920',
    ),
    'tt0067992' => array( // Willy Wonka and the Chocolate Factory
        'music-original-song-score-or-adaptation-score' => '/qm88JmGbATOZvBlAhYEuoRYAzRU.jpg 1920',
    ),
    'tt0038166' => array( // The Three Caballeros
        'music-original-song-score-or-adaptation-score' => '/goO9wsiEBRnxgIiOf1X5whlnilk.jpg 1920',
    ),
    'tt0036326' => array( // Saludos Amigos
        'music-original-song-score-or-adaptation-score' => '/3LUEd8bXZ6v7a4weEHE1JeeUSlA.jpg 1920',
    ),
    'tt24458622' => array( // “The Journey”
        'music-original-song' => '/RNlpRG2pyyjt8UllGKo1yxnfWB.jpg 3840',
    ),
    'tt8105234' => array( // “The Fire Inside”
        'music-original-song' => '/XNPrGUEfpgfVDWhpAtXevDeCYs.jpg 1419',
    ),
    'tt5850650' => array( // “Applause”
        'music-original-song' => '/iCNTUqTC81GEK9f1siJgCUuAdlB.jpg 2405',
    ),
    'tt10344522' => array( // “Somehow You Do”
        'music-original-song' => '/cENFyCkRu7aTPdAs8IvcVAkNPUG.jpg 1920',
    ),
    'tt7689964' => array( // “I'll Fight”
        'music-original-song' => '/rFAmJrnShbc0MHwObw4fTgIkzkG.jpg 3840',
    ),
    'tt5301662' => array( // “Stand Up For Something”
        'music-original-song' => '/6VklqykBKToNeZ1hvkddBQYNvha.jpg 1280',
    ),
    'tt4185572' => array( // “Til It Happens To You”
        'music-original-song' => '/5ZrNlupfDMalMqm0QL1m7gk5jce.jpg 2048',
    ),
    'tt0166943' => array( // “Music Of My Heart”
        'music-original-song' => '/7hBaF3ifZYhU0HaJbPqiiyS9iMy.jpg 1280',
    ),
    'tt0118880' => array( // “How Do I Live”
        'music-original-song' => '/3nEWOE1a7W5RprD2hq7U84Yg8tV.jpg 1448',
        'sound-mixing' => '/A9CSZ3idF3PsfASWf9f0qA9Fj8b.jpg 1452',
    ),
    'tt0118055' => array( // “Because You Loved Me”
        'music-original-song' => '/gn3MpuRcv4gKMHs002tMQfeOTvG.jpg 1920',
    ),
    'tt0093493' => array( // “Nothing's Gonna Stop Us Now”
        'music-original-song' => '/mATV3KhUJmJj601Rd3AJUvAxGj6.jpg 1280',
    ),
    'tt0056671' => array( // “Walk On The Wild Side”
        'music-original-song' => '/qKBY52fMR5HJUPV1trzS54Ht9Wn.jpg 2293',
    ),
    'tt0054652' => array( // “Bachelor In Paradise”
        'music-original-song' => '/fQbPmEIHhfMrAkrves0SusUZtBZ.jpg 2844',
    ),
    'tt0052876' => array( // “The Hanging Tree”
        'music-original-song' => '/glLU8JK1hDiicAJ9WbUMLkYeLI5.jpg 1920',
    ),
    'tt0042332' => array( // “Bibbidi-Bobbidi-Boo”
        'music-original-song' => '/2GJPdCpye05FmdNkTyoheQWJWiX.jpg 2960',
    ),
    'tt0099785' => array( // “Somewhere In My Memory”
        'music-original-song' => '/efIcElX99xIrxWhpvRUU8LlRuHa.jpg 1920',
    ),
    'tt0048292' => array( // The Legend of Rock-a-bye Point
        'short-film-animated' => '/jWg473qrhFznarujdW9JzPGsZgh.jpg 1280',
    ),
    'tt0047959' => array( // Crazy Mixed Up Pup
        'short-film-animated' => '/rHT4m15c05EYyEN4k0AK0LZacBc.jpg 1920',
    ),
    'tt0038413' => array( // Chopin's Musical Moments
        'short-film-animated' => '/bumdnPFruDGx3STEiiwgHaKmCaT.jpg 1280',
    ),
    'tt0035812' => array( // The Dizzy Acrobat
        'short-film-animated' => '/sZ0IAnZ7ACj0CbPiRrpEWgJmEIV.jpg 1911',
    ),
    'tt0033424' => array( // Boogie Woogie Bugle Boy of Company B
        'short-film-animated' => '/lbc4TQesaDl7Ck9IkxG2Dnu4ox1.jpg 1280',
    ),
    'tt0025332' => array( // Jolly Little Elves
        'short-film-animated' => '/3WTlrurXA4b3PVgSWvlvKweJY7D.jpg 1280',
    ),
    'tt0142655' => array( // The Merry Old Soul
        'short-film-animated' => '/bdnWoPiX43Q8hEkdWbgCbhXCx69.jpg 1280',
    ),
    'tt0035954' => array( // Greetings Bait!
        'short-film-animated' => '/iSnLMmVhFGjFz4F4CD5qoCSPkWv.jpg 1280',
    ),
    'tt0036264' => array( // Pigs in a Polka
        'short-film-animated' => '/riFRX2dW5cIeK9zEfyeD6qk6okf.jpg 1458',
    ),
    'tt0033715' => array( // Hiawatha's Rabbit Hunt
        'short-film-animated' => '/5GQXPw9JO5p1c3eGEZ3uBtfO17N.jpg 1280',
    ),
    'tt0034097' => array( // Rhapsody in Rivets
        'short-film-animated' => '/tTO2OZvz7k15WId2b549gIwf8y9.jpg 1280',
    ),
    'tt0033260' => array( // A Wild Hare
        'short-film-animated' => '/5cDDC9GXtqvKi1p1W2sIDtAHA2f.jpg 1280',
    ),
    'tt0023067' => array( // It's Got Me Again
        'short-film-animated' => '/rwG6Bjr7yi67u7qDuAfw7hN8Ig0.jpg 1280',
    ),
    'tt20240228' => array( // The Flying Sailor
        'short-film-animated' => '/oSQpCT0f9MRMtSksPYOsQJqsBf2.jpg 1280',
    ),
    'tt2097943' => array( // Wild Life
        'short-film-animated' => '/yuHQ2ThejNNWbGCogXsAkJ3vXYj.jpg 1921',
    ),
    'tt0200282' => array( // When the Day Breaks
        'short-film-animated' => '/tewpmpIX9lYY4PAfW3rrKSFIz8o.jpg 1280',
    ),
    'tt0102997' => array( // Strings
        'short-film-animated' => '/uhUhqhydw1a9SZzzWGSroSBjFYb.jpg 1280',
    ),
    'tt0046760' => array( // Beauty and the Bull
        'short-subject-two-reel' => '/cfPgMt4JgQ5rjISXNt1nizaKC7k.jpg 1280',
    ),
    'tt1860357' => array( // Deepwater Horizon
        'sound-editing' => '/dizlULCEQTMxOqje964Myfjf3NR.jpg 1920',
    ),
    'tt1091191' => array( // Lone Survivor
        'sound-editing' => '/lBnjPVaLtmPVBbno7HsXrzDfRtU.jpg 1920',
    ),
    'tt0106582' => array( // Cliffhanger
        'sound-editing' => '/yag8tDHuKPCAEhIYwViWjX9pKTe.jpg 2240',
    ),
    'tt0112462' => array( // Batman Forever
        'sound-editing' => '/lBow9dwDmKHEOgl3DpQvILPaWzU.jpg 1280',
        'sound-mixing' => '/bUtwPCEd4C0AYAGbfqzUPPCSevl.jpg 3840',
    ),
    'tt0109444' => array( // Clear and Present Danger
        'sound-editing' => '/zMgunOcou9Fx8YMyeaOunNG4aec.jpg 2238',
        'sound-mixing' => '/3ZLxXAIGSTSDP9cCImsDOfLrGnp.jpg 1920',
    ),
    'tt0105690' => array( // Under Siege
        'sound-editing' => '/16pBkYZme5l30gkXe8IRZjbILby.jpg 2893',
        'sound-mixing' => '/9cpD2jKqU6n3Li3cb9L0Sq1GwL3.jpg 2830',
    ),
    'tt6644200' => array( // A Quiet Place
        'sound-editing' => '/wpB9YQivH6VayJdQV3SVkBDSwwz.jpg 1280',
    ),
    'tt0119094' => array( // Face/Off
        'sound-editing' => '/xA1cqQKPZNnxsKVWc0iOxBdUrEZ.jpg 2160',
    ),
    'tt1055369' => array( // Transformers: Revenge of the Fallen
        'sound-mixing' => '/1o84b9nOgL5ampXcNTRQA5lC4eJ.jpg 1422',
    ),
    'tt0120746' => array( // The Mask of Zorro
        'sound-mixing' => '/n4zqepPLEoQIgzSGq7pEfQbnXcG.jpg 1422',
    ),
    'tt0117500' => array( // The Rock
        'sound-mixing' => '/2O6hWydRQ3jCyBgJTlpxXdquuyE.jpg 1428',
    ),
    'tt0096933' => array( // Black Rain
        'sound-mixing' => '/sHPZRrsQCnwBzDTY63wDhDyrNAs.jpg 3840',
    ),
    'tt0120616' => array( // The Mummy
        'sound-mixing' => '/8UqqhO9tfbqkH2unzCV8i3kpcZo.jpg 1920',
    ),
    'tt0118571' => array( // Air Force One
        'sound-mixing' => '/cOfXwmcBVF0DOKzsWHu6R5FHBQj.jpg 1423',
    ),
    'tt0112740' => array( // Crimson Tide
        'sound-mixing' => '/vxtN1kfnbmm98w9GyCoDEhjndVv.jpg 1422',
    ),
    'tt0099371' => array( // Days of Thunder
        'sound-mixing' => '/jvTu66SWxBA4Kuu4lgriNgsQOGy.jpg 2500',
    ),
    'tt0090022' => array( // Silverado
        'sound-mixing' => '/nkDdom4Xtw8b5rAgx1rYv3C4sPH.jpg 1920',
    ),
    'tt0325710' => array( // The Last Samurai
        'sound-mixing' => '/mcrqx7bYXFuYpCfMQQdDuJK0rwW.jpg 1408',
    ),
    'tt1809398' => array( // Unbroken
        'sound-mixing' => '/sOYqXAWteJds0RyNX45CoL67H8L.jpg 3200',
    ),
    'tt0082894' => array( // Pennies from Heaven
        'sound-mixing' => '/87aZgJADdcCKk0eVdeakLXGh74P.jpg 1920',
    ),
    'tt0038205' => array( // The Unseen
        'sound-recording' => '/f2vdpbI7W6bj0c0FmeuAXquGOMq.jpg 1920',
    ),
    'tt0035262' => array( // Road to Morocco
        'sound-recording' => '/rwlKfGeMq9D4IaksPQUFQmL2Hc4.jpg 1293',
    ),
    'tt0040607' => array( // Moonrise
        'sound-recording' => '/bQs7HGgLuVxhxG0eMEH3Lvqw3df.jpg 1480',
    ),
    'tt0034742' => array( // Flying Tigers
        'sound-recording' => '/umaPLEW4js4ADDvuSdjATdJNuKx.jpg 2048',
    ),
    'tt0026027' => array( // $1,000 a Minute
        'sound-recording' => '/ujdJHjl8MwjLe5fcCfzXNIKLrKO.jpg 1440',
    ),
    'tt0047550' => array( // Susan Slept Here
        'sound-recording' => '/wzXGuw434Ab0PiCmM2y4v0OrBvc.jpg 1920',
    ),
    'tt0031455' => array( // The Hunchback of Notre Dame
        'sound-recording' => '/mt1RJGw7LvAoIGflIqYG87u84Xq.jpg 1480',
    ),
    'tt6264654' => array( // Free Guy
        'visual-effects' => '/rOJb0yQOCny0bPjg8bCLw8DyAD7.jpg 3050',
    ),
    'tt10872600' => array( // Spider-Man: No Way Home
        'visual-effects' => '/4cHHREQjGUAC1Utb093oGSoga68.jpg 3840',
    ),
    'tt4154796' => array( // Avengers: Endgame
        'visual-effects' => '/7ct2hrZznq7KrvS8hdYkoJR4uyH.jpg 1920',
    ),
    'tt4154756' => array( // Avengers: Infinity War
        'visual-effects' => '/pbnxUEoC1rXqGwd52UV9pNA8gR6.jpg 2400',
    ),
    'tt3896198' => array( // Guardians of the Galaxy Vol. 2
        'visual-effects' => '/8sbCa7ziMXY9YhfNZ2xvlBAjyR.jpg 2848',
    ),
    'tt1843866' => array( // Captain America: The Winter Soldier
        'visual-effects' => '/1T5xa1oxgNHIg3iqwCtOB9dlvWK.jpg 1281',
    ),
    'tt1300854' => array( // Iron Man 3
        'visual-effects' => '/8xNtj4flishbJt2BEDNfOuEzj2H.jpg 1419',
    ),
    'tt0848228' => array( // Marvel's The Avengers
        'visual-effects' => '/qBA30phXrzdOoczZnsU4EKNIAt1.jpg 3700',
    ),
    'tt1228705' => array( // Iron Man 2
        'visual-effects' => '/AsxjGSynX99tN8TJKwdYHL9L8Vx.jpg 3840',
    ),
    'tt0371746' => array( // Iron Man
        'visual-effects' => '/uF5ArcHJZeXTh4qqAE08iRv0r57.jpg 1422',
    ),
    'tt0038984' => array( // A Stolen Life
        'visual-effects' => '/y7Kr3zXDOJ0QgRyTmS1RFJGMjxF.jpg 2752',
    ),
    'tt0034162' => array( // The Sea Wolf
        'visual-effects' => '/t7CReUf3PDHBffdEjSjXhbIkUqO.jpg 1480',
    ),
    'tt1677720' => array( // Ready Player One
        'visual-effects' => '/xHcDcsAAX7ty7hHoHIJId0DKWNh.jpg 1408',
    ),
    'tt1408101' => array( // Star Trek Into Darkness
        'visual-effects' => '/1P34t84P9JQ5NvJMqNHNDTVDB8Z.jpg 1920',
    ),
    'tt0304141' => array( // Harry Potter and the Prisoner of Azkaban
        'visual-effects' => '/j6771XXKKwZmWwchGe5A7RNLKsP.jpg 2844',
    ),
    'tt0093058' => array( // Full Metal Jacket
        'writing-adapted-screenplay' => '/k26P1VeTTc1OJgCUGi6VYf8uUUb.jpg 3840',
    ),
    'tt0038574' => array( // Great Expectations
        'writing-adapted-screenplay' => '/yoDENRhziaWODbIT0PDfZLQ5zGW.jpg 2729',
        'art-direction-black-and-white' => '/yoDENRhziaWODbIT0PDfZLQ5zGW.jpg 2729',
    ),
    'tt0037558' => array( // Brief Encounter
        'writing-adapted-screenplay' => '/mZZ7mwIVf8hABvDe3xLbW2Z5sl.jpg 1920',
    ),
    'tt0046521' => array( // Vitelloni
        'writing-original-screenplay' => '/wok9IMLWcj34SLESKIUJB1xSHoL.jpg 3840',
    ),
    'tt0038823' => array( // Paisan
        'writing-original-screenplay' => '/fSZAG3bVLDZLmelXhbFrnTz3YuQ.jpg 1600',
    ),
    'tt0077711' => array( // Autumn Sonata
        'writing-original-screenplay' => '/6A87d3WoufqycxCqWcph9u79HGY.jpg 1800',
    ),
    'tt0050986' => array( // Wild Strawberries
        'writing-original-screenplay' => '/nM2j18YFScHX5zDFHTqov8vURY9.jpg 1600',
    ),
    'tt0383694' => array( // Vera Drake
        'writing-original-screenplay' => '/dvRpgojAgzNSwD0QRZDAYwLIT2x.jpg 3840',
    ),
    'tt0047152' => array( // Knock on Wood
        'writing-original-screenplay' => '/zeIbItfG8cPFNawVc94yETafi9i.jpg 1920',
    ),
    'tt2096673' => array( // Inside Out
        'writing-original-screenplay' => '/2IwDbObOTG0Qc2YIK6lXa1wQ4xe.jpg 3840',
    ),
    'tt37798645' => array( // All the Empty Rooms
        'documentary-short-subject' => '/1sHqbaaTzry9ig1xfSwAYXJjLNg.jpg 3840',
    ),
    'tt33365259' => array( // Two People Exchanging Saliva
        'short-film-live-action' => '/wrZVDVjwwiojhYg2APIrqWQG99Z.jpg 1300',
    ),
    'tt23628262' => array( // The Elephant Whisperers
        'documentary-short-subject' => '/9e6yKCzsiGQ26OX5yqIOwB9UrcE.jpg 2048',
    ),
    'tt12888462' => array( // My Octopus Teacher
        'documentary-feature' => '/40ylfeCf6ZhPl7SsCmfMZfpleSA.jpg 3840',
    ),
    'tt3808342' => array( // Son of Saul
        'international-feature-film' => '/5gOZZmICppNlacswrcVMSWWJoWv.jpg 3840',
    ),
    'tt1454468' => array( // Gravity
        'directing' => '/8qKzVwxGz49B5YVbXG7efbWreVW.jpg 1421',
        'cinematography' => '/htUkRdDdI89m5ZbNH8AJGrul7Qu.jpg 1280',
        'film-editing' => '/3e4BwblCGMFMZCxObFLEsF8xGen.jpg 1920',
        'music-original-score' => '/bW8Qv0umLVwLsbjpgQqge3mJPWu.jpg 2135',
        'sound-mixing' => '/bDm257qhqu4KVQBEzmxSTtsPgd.jpg 1440',
        'sound-editing' => '/f0XAHvDrG0Di7ScyOvNynfNnsXX.jpg 1927',
        'visual-effects' => '/2fAsf3kwUYnt63avN0zQAz6sP8F.jpg 3840',
    ),
    'tt0112384' => array( // Apollo 13
        'film-editing' => '/9eevpwqoQENBSUvFZTVo2Pm0pak.jpg 2271',
        'sound-mixing' => '/jNxdiC31LPNroKkkw17l5KrINQQ.jpg 3840',
    ),
    'tt0110357' => array( // The Lion King
        'music-original-song' => '/kAZ0AtzFlsP9tikLevnz2x84QA8.jpg 1920',
    ),
    'tt0086423' => array( // Tender Mercies
        'writing-original-screenplay' => '/rJ04YqPLvKGOife77QW8UobI0Um.jpg 1970',
    ),
    'tt0082031' => array( // Arthur
        'actor-in-a-supporting-role' => '/hRBwSIydFdINqkHshH2yldj6lVJ.jpg 1920',
        'music-original-song' => '/97weUzzeU2HM3ZzkAWZW7tpUZ1I.jpg 1920',
    ),
    'tt0078902' => array( // Breaking Away
        'writing-original-screenplay' => '/Difw5ygCE5cMFMRP2BRe16d7PI.jpg 1920',
    ),
    'tt0065234' => array( // Z
        'international-feature-film' => '/9JqWpPk3mGCu5cSesFmFX8dsO0H.jpg 1280',
        'film-editing' => '/5MAsp0rHaR1dRlQeXS2eA6v2yKO.jpg 1280',
    ),
    'tt0060397' => array( // Fantastic Voyage
        'art-direction-color' => '/q8I41fQPe0iC50dLpY6pVeRg1Qm.jpg 1451',
        'visual-effects' => '/sxMZrZiMvtlwk7kaCPYmwzdcW4v.jpg 1451',
    ),
    'tt0059084' => array( // Darling
        'actress-in-a-leading-role' => '/n5426uowpvOIIFTCVrx2zxHpfjF.jpg 2865',
        'writing-original-screenplay' => '/hpvy3CbTv02kC923R7MWCexqkji.jpg 2858',
        'costume-design-black-and-white' => '/im7wIAUGHRopoaAuItiqQJNvK8Z.jpg 2000',
    ),
    'tt0057163' => array( // Hud
        'cinematography-black-and-white' => '/pJEpjcOnCyPji4k7ldElpmR2xHt.jpg 3208',
        'actress-in-a-leading-role' => '/zwG0xRwpAd42FmpAELc6CjMYfOE.jpg 2257',
        'actor-in-a-supporting-role' => '/ffdoiNirTeqtp0Igd3PzUQ8bpVO.jpg 1600',
    ),
    'tt0053793' => array( // Elmer Gantry
        'actress-in-a-supporting-role' => '/3LlOrU7VX8JQykEASAQJLi6Z0Iy.jpg 1280',
        'writing-adapted-screenplay' => '/fcCALvuMmRUxRrSuxpvt1FTZqqi.jpg 3840',
    ),
    'tt0046008' => array( // The Living Desert
        'documentary-feature' => '/pcWiti4Kb2HzfwkVzs3LiechX2u.jpg 1280',
    ),
    'tt0044391' => array( // The Bad and the Beautiful
        'writing-adapted-screenplay' => '/roBZ02l6v4n06rn3NdhWqa7z13q.jpg 1477',
        'cinematography-black-and-white' => '/rBnDWuY3pvBFNlJpPQNYQ0gEE1H.jpg 1477',
        'art-direction-black-and-white' => '/mEulAYVvg3SOTEMOze8d6o7kd1q.jpg 1470',
        'actress-in-a-supporting-role' => '/rBnDWuY3pvBFNlJpPQNYQ0gEE1H.jpg 1477',
        'costume-design-black-and-white' => '/rBnDWuY3pvBFNlJpPQNYQ0gEE1H.jpg 1477',
    ),
    'tt0037465' => array( // Wilson
        'cinematography-color' => '/qqpPV8rGULqjRQBwnBUdcILczkz.jpg 3840',
    ),
    'tt0036261' => array( // Phantom of the Opera
        'art-direction-color' => '/jLy2adT5Rg41zWSY8aBl3rKEivA.jpg 1920',
        'cinematography-color' => '/kZ8YUmFhptzryk6PUOi3xg8w9J8.jpg 1920',
    ),
    'tt0033152' => array( // The Thief of Bagdad
        'art-direction-color' => '/yIuzrKwyfHdHeS65kAK88zOoloZ.jpg 1478',
        'visual-effects' => '/4kLZEm8UTFKedQKNQw3Eim2rOxJ.jpg 1478',
        'cinematography-color' => '/yATE3lcTKcV6TumzF3Vr1TSEl4g.jpg 1468',
    ),
    'tt0056262' => array( // Meredith Willson's The Music Man
        'music-original-song-score-or-adaptation-score' => '/rcXsUY3rgA6T3V8mIcyxabWIiBc.jpg 3840',
    ),
    'tt0063442' => array( // Planet of the Apes
        'honorary-award' => '/sHwJa7RhGW4cf3TgZaXRVGh0cvu.jpg 1447',
    ),
    'tt0066473' => array( // Tora! Tora! Tora!
        'visual-effects' => '/4QbTtz4XwuezzdhKrFBBsBCxvP7.jpg 1920',
    ),
    'tt0067483' => array( // Nicholas and Alexandra
        'art-direction' => '/mkLD1Bs1bMEtwuN80iPuuGRGCRq.jpg 1280',
    ),
    'tt0070640' => array( // Save the Tiger
        'actor-in-a-leading-role' => '/3NlHO8sZbHv7ESPGueJ4pqjgX6C.jpg 1845',
    ),
    'tt0078872' => array( // The Black Stallion
        'special-achievement-award-sound-editing' => '/6xxCLO1odtLvoZXUyGm9czAMqno.jpg 1280',
    ),
    'tt0109348' => array( // Bullets over Broadway
        'actress-in-a-supporting-role' => '/bRLOSyaItSjJRbhUPC89AP2nwMn.jpg 1920',
    ),
    'tt0110428' => array( // The Madness of King George
        'art-direction' => '/5wlQV8dpNBPHseBDT0EiftiMdYt.jpg 1920',
    ),
    'tt0790636' => array( // Dallas Buyers Club
        'actor-in-a-leading-role' => '/301ZgAjWz8mFnBNFYM4dLFhGhfw.jpg 1280',
        'actor-in-a-supporting-role' => '/hLFhSMB8G5q64Xbk1Dof2uDir6G.jpg 1280',
        'makeup-and-hairstyling' => '/ra9L3lX1pmhgwwkmEGNLBoa4y8U.jpg 1280',
    ),
    'tt0100486' => array( // Reversal of Fortune
        'actor-in-a-leading-role' => '/2pY9W7Cg86bHDr8txTrr29MvWDe.jpg 1920',
    ),
    'tt0056241' => array( // The Miracle Worker
        'actress-in-a-leading-role' => '/5bvQEihHBKJ0Rs1J46HcG0wASDr.jpg 2048',
        'actress-in-a-supporting-role' => '/5bvQEihHBKJ0Rs1J46HcG0wASDr.jpg 2048',
    ),
    'tt0064639' => array( // Marooned
        'visual-effects' => '/d5agxNrduE1LdnXmgN8QNRiSlL9.jpg 1280',
    ),
    'tt0019257' => array( // The Patriot
        'writing-adapted-screenplay' => '/pW223GtoBXdhYxdux4YohErWetZ.jpg 1440',
    ),
    'tt29795707' => array( // WAR IS OVER! Inspired by the Music of John & Yoko
        'short-film-animated' => '/ulKRqaetuOTOLeQu9zj1FLhSoF9.jpg 1920',
    ),
    'tt1563725' => array( // Logorama
        'short-film-animated' => '/jepeB7fLQobRPfj4fq8nZDkG5tc.jpg 1920',
    ),
    'tt0037090' => array( // Mouse Trouble
        'short-film-animated' => '/oCoZCJEzeffUO0He0APvn7ZUOde.jpg 2000',
    ),
    'tt14205554' => array( // KPop Demon Hunters
        'music-original-song' => '/w3Bi0wygeFQctn6AqFTwhGNXRwL.jpg 3840',
        'animated-feature-film' => '/lRoKJRmPx6SAVKhxR3LLWteENP9.jpg 2507',
    ),
    'tt1204342' => array( // The Muppets
        'music-original-song' => '/hCm6k2YaKeznaLNsmAlNvnL1Uc3.jpg 3840',
    ),
    'tt0120855' => array( // Tarzan
        'music-original-song' => '/7zFetidzxHaRxwDWc0QpwbFeswL.jpg 1920',
    ),
    'tt0068326' => array( // Butterflies Are Free
        'actress-in-a-supporting-role' => '/g8ILtBUKi9BphXGnVRsUtviAaAp.jpg 1920',
    ),
    'tt0049966' => array( // Written on the Wind
        'actress-in-a-supporting-role' => '/hFUKWcRtgN3MxJ3clyQpDVCuUJy.jpg 1845',
    ),
    'tt0094670' => array( // The Appointments of Dennis Jennings
        'short-film-live-action' => '/zi9qA7DAYGPR6xSasKneiIR5bhP.jpg 2096',
    ),
    'tt2948356' => array( // Zootopia
        'animated-feature-film' => '/3aAV0sWY3NowjZP0OwWTIV4Z7vB.jpg 3840',
    ),
    'tt0033712' => array( // Here Comes Mr. Jordan
        'writing-adapted-screenplay' => '/yywAnyOJEeEIxykb8JjGb9CdWZI.jpg 3840',
    ),
    'tt0050194' => array( // Birds Anonymous
        'short-film-animated' => '/qkilHuHUB6IRkgwJd9SH66TjSAc.jpg 1281',
    ),
    'tt0057187' => array( // Irma La Douce
        'music-original-song-score-or-adaptation-score' => '/fBuiISsZN3XvnfOnXZKsysnep2X.jpg 1437',
    ),
    'tt0095638' => array( // The Milagro Beanfield War
        'music-original-score' => '/oWD8Dc2UPAxlBeucNpE5ADSgA20.jpg 3840',
    ),
    'tt0082736' => array( // Mephisto
        'international-feature-film' => '/tXJigpkdmeZqaNvRCcvU2T8iynk.jpg 1789',
    ),
    'tt0062131' => array( // A Place to Stand
        'short-film-live-action' => '/lJV0Ph9pkxmUYTrdzsSAewrFTHL.jpg 1280',
    ),
    'tt6587046' => array( // The Boy and the Heron
        'animated-feature-film' => '/olVjQX7ACK9zrnzYvVzRenPSKzR.jpg 3840',
    ),
    'tt0094291' => array( // Wall Street
        'actor-in-a-leading-role' => '/e3VAqMReOdmBA4aKUrwpWXByJvX.jpg 1920',
    ),
);
