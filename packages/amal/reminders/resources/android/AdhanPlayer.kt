package com.amal.plugins.reminders

import android.content.Context
import android.media.AudioAttributes
import android.media.AudioFocusRequest
import android.media.AudioManager
import android.media.MediaPlayer
import android.util.Log
import androidx.fragment.app.FragmentActivity
import androidx.lifecycle.DefaultLifecycleObserver
import androidx.lifecycle.LifecycleOwner
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONObject

/**
 * Plays a bundled adhan so it can be heard before a prayer time. Uses the
 * media volume, one at a time, and stops when the app is left.
 */
object AdhanPlayer {
    private const val FINISHED = "Amal\\Reminders\\Events\\AdhanFinished"

    private class Session(val adhan: String, val player: MediaPlayer, val focus: AudioFocusRequest)

    private var current: Session? = null
    private var watched: FragmentActivity? = null

    @Synchronized
    fun play(activity: FragmentActivity, adhan: String): Boolean {
        stop(activity)
        val sound = if (adhan == "fajr") "amal_adhan_fajr" else "amal_adhan"
        val resource = activity.resources.getIdentifier(sound, "raw", activity.packageName)
        if (resource == 0) return false

        val attributes = AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_MEDIA)
            .setContentType(AudioAttributes.CONTENT_TYPE_SPEECH)
            .build()
        val audio = activity.getSystemService(AudioManager::class.java) ?: return false
        val player = MediaPlayer.create(activity.applicationContext, resource, attributes, audio.generateAudioSessionId()) ?: return false
        val focus = AudioFocusRequest.Builder(AudioManager.AUDIOFOCUS_GAIN_TRANSIENT)
            .setAudioAttributes(attributes)
            .setOnAudioFocusChangeListener { change ->
                if (change == AudioManager.AUDIOFOCUS_LOSS || change == AudioManager.AUDIOFOCUS_LOSS_TRANSIENT) finished(activity, player)
            }
            .build()

        if (audio.requestAudioFocus(focus) != AudioManager.AUDIOFOCUS_REQUEST_GRANTED) {
            player.release()
            return false
        }

        current = Session(adhan, player, focus)
        player.setOnCompletionListener { finished(activity, it) }
        player.setOnErrorListener { failed, what, extra ->
            Log.w("AmalReminders", "Adhan playback failed: $what/$extra")
            finished(activity, failed)
            true
        }

        return try {
            player.start()
            stopWhenLeaving(activity)
            true
        } catch (e: IllegalStateException) {
            Log.w("AmalReminders", "Adhan not started: ${e.message}")
            stop(activity)
            false
        }
    }

    @Synchronized
    fun stop(context: Context) {
        val session = current ?: return
        current = null
        session.player.release()
        context.getSystemService(AudioManager::class.java)?.abandonAudioFocusRequest(session.focus)
    }

    /** Ended without the stop button: tell PHP, unless another adhan has already replaced it. */
    @Synchronized
    private fun finished(activity: FragmentActivity, player: MediaPlayer) {
        val session = current?.takeIf { it.player === player } ?: return
        stop(activity)
        val payload = JSONObject().put("adhan", session.adhan).toString()
        activity.runOnUiThread { NativeActionCoordinator.dispatchEvent(activity, FINISHED, payload) }
    }

    private fun stopWhenLeaving(activity: FragmentActivity) {
        if (watched === activity) return
        watched = activity
        activity.runOnUiThread {
            activity.lifecycle.addObserver(object : DefaultLifecycleObserver {
                override fun onStop(owner: LifecycleOwner) {
                    current?.let { finished(activity, it.player) }
                }

                override fun onDestroy(owner: LifecycleOwner) {
                    if (watched === activity) watched = null
                }
            })
        }
    }
}
