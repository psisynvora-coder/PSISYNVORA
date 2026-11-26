import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

// Pengujian endpoint GET /api/webhooks/whatsapp dengan token tidak valid (harus 403 Forbidden)
def conn = new URL(GlobalVariable.BASE_URL + '/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=salah&hub.challenge=12345').openConnection()
conn.setRequestMethod('GET')
int status = conn.getResponseCode()
assert status == 403 : "Expected HTTP 403 Forbidden for invalid verify_token, got ${status}"
