import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/pembayaran/bukti')
WebUI.verifyMatch(WebUI.getUrl(), '.*/login.*', true)
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/verifikasi-pembayaran/1/bukti')
WebUI.verifyMatch(WebUI.getUrl(), '.*/login.*', true)

Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/verifikasi-pembayaran/1/bukti')
WebUI.verifyElementVisible(findTestObject('Object Repository/Common_Navigasi/pesan_403_Akses_Ditolak'))
WebUI.closeBrowser()
